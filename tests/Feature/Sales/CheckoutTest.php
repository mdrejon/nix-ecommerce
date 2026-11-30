<?php

namespace Tests\Feature\Sales;

use App\Enums\CouponScope;
use App\Enums\DiscountType;
use App\Enums\OrderStatusType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Models\Country;
use Modules\Shipping\Enums\ShippingCostType;
use Modules\Shipping\Enums\ShippingMethodType;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\Models\ShippingZone;
use Modules\Shipping\Models\ShippingZoneLocation;
use Modules\Tax\Models\TaxClass;
use Modules\Tax\Models\TaxRate;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected Product $productA;

    protected Product $productB;

    protected Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->vendorA = Vendor::query()->create([
            'name' => 'Vendor One',
            'slug' => 'vendor-one',
            'email' => 'v1@example.com',
            'status' => VendorStatus::Active,
            'commission_rate' => 10.0,
        ]);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Vendor Two',
            'slug' => 'vendor-two',
            'email' => 'v2@example.com',
            'status' => VendorStatus::Active,
            'commission_rate' => 15.0,
        ]);

        $taxClass = TaxClass::query()->create([
            'name' => 'Standard',
            'slug' => 'standard',
            'is_default' => true,
        ]);
        TaxRate::query()->create([
            'tax_class_id' => $taxClass->id,
            'name' => 'VAT 10%',
            'country_id' => $this->country->id,
            'rate' => 10.0,
            'priority' => 1,
        ]);

        $settings = app(SettingsRepository::class);
        $settings->set('tax.enabled', true);
        $settings->set('tax.prices_include_tax', false);

        $zone = ShippingZone::query()->create(['name' => 'BD Zone', 'is_active' => true]);
        ShippingZoneLocation::query()->create(['zone_id' => $zone->id, 'country_id' => $this->country->id]);
        ShippingMethod::query()->create([
            'zone_id' => $zone->id,
            'type' => ShippingMethodType::FlatRate,
            'name' => 'Flat Courier',
            'cost' => 50.0,
            'cost_type' => ShippingCostType::PerOrder,
            'is_active' => true,
        ]);

        $this->productA = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'CHK000000000001',
            'name' => 'Vendor A Laptop Stand',
            'slug' => 'vendor-a-laptop-stand',
            'type' => ProductType::Simple,
            'sku' => 'V1-LS',
            'regular_price' => 100.00,
            'min_price' => 100.00,
            'max_price' => 100.00,
            'tax_class_id' => $taxClass->id,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->productB = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'CHK000000000002',
            'name' => 'Vendor B Desk Mat',
            'slug' => 'vendor-b-desk-mat',
            'type' => ProductType::Simple,
            'sku' => 'V2-DM',
            'regular_price' => 200.00,
            'min_price' => 200.00,
            'max_price' => 200.00,
            'tax_class_id' => $taxClass->id,
            'manage_stock' => true,
            'stock_qty' => 8,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_two_vendor_checkout_creates_snapshots_deducts_stock_recalculates_price_and_is_idempotent(): void
    {
        $this->actingAs($this->customer)
            ->postJson(route('cart.items.store'), ['product_id' => $this->productA->id, 'qty' => 2])
            ->assertOk();
        $this->actingAs($this->customer)
            ->postJson(route('cart.items.store'), ['product_id' => $this->productB->id, 'qty' => 1])
            ->assertOk();

        $coupon = Coupon::query()->create([
            'name' => 'Cart 30 Off',
            'code' => 'SAVE30',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 30.00,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->postJson(route('cart.coupons.store'), ['code' => 'SAVE30'])
            ->assertOk();

        // Price changes between adding to cart and checkout: productA goes from 100 -> 120
        $this->productA->update(['regular_price' => 120.00, 'min_price' => 120.00, 'max_price' => 120.00]);

        $this->actingAs($this->customer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Checkout')
                ->where('cart.subtotal', 440) // 2*120 + 200
                ->where('cart.discount', 30)
            );

        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $idempotencyKey,
            'billing' => [
                'first_name' => 'Rahim',
                'last_name' => 'Uddin',
                'email' => $this->customer->email,
                'phone' => '+8801711111111',
                'address_1' => 'House 12, Road 4',
                'country_id' => $this->country->id,
                'zip' => '1207',
            ],
            'same_as_billing' => true,
            'payment_method' => 'cod',
            'save_address' => true,
        ];

        $firstResponse = $this->actingAs($this->customer)->post(route('checkout.store'), $payload);
        $order = Order::query()->firstOrFail();

        $firstResponse->assertRedirect(route('checkout.success', $order->number));

        // 1 order, 2 sub_orders, 2 order_items
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('sub_orders', 2);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseCount('order_addresses', 2);
        $this->assertDatabaseCount('coupon_redemptions', 1);
        $this->assertDatabaseCount('addresses', 1);

        // Totals: subtotal = 440, discount = 30, taxable = 410 -> tax = 41, shipping = 50*2 = 100, grand = 440 - 30 + 41 + 100 = 551
        $this->assertSame(440.0, (float) $order->subtotal);
        $this->assertSame(30.0, (float) $order->discount_total);
        $this->assertSame(100.0, (float) $order->shipping_total);
        $this->assertSame(41.0, (float) $order->tax_total);
        $this->assertSame(551.0, (float) $order->grand_total);

        // Stock deducted
        $this->assertSame(8, $this->productA->fresh()->stock_qty);
        $this->assertSame(7, $this->productB->fresh()->stock_qty);

        // Coupon used_count incremented & cart cleared
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseCount('cart_items', 0);

        // Vendor customers attached
        $this->assertDatabaseHas('vendor_customers', ['vendor_id' => $this->vendorA->id, 'user_id' => $this->customer->id]);
        $this->assertDatabaseHas('vendor_customers', ['vendor_id' => $this->vendorB->id, 'user_id' => $this->customer->id]);

        // Double submit with same idempotency_key returns existing order without modifying stock
        $this->actingAs($this->customer)
            ->post(route('checkout.store'), $payload)
            ->assertRedirect(route('checkout.success', $order->number));

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(8, $this->productA->fresh()->stock_qty);

        // Success page accessible to owner, forbidden to other user
        $this->actingAs($this->customer)
            ->get(route('checkout.success', $order->number))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Checkout/Success')
                ->where('order.number', $order->number)
                ->has('order.sub_orders', 2)
            );

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->get(route('checkout.success', $order->number))
            ->assertForbidden();
    }

    public function test_cancel_unpaid_orders_command_restores_stock_and_coupon_usage(): void
    {
        $this->actingAs($this->customer)
            ->postJson(route('cart.items.store'), ['product_id' => $this->productA->id, 'qty' => 3])
            ->assertOk();

        $coupon = Coupon::query()->create([
            'name' => 'Online Promo',
            'code' => 'ONLINE10',
            'discount_type' => DiscountType::Fixed,
            'discount_amount' => 10.00,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->postJson(route('cart.coupons.store'), ['code' => 'ONLINE10'])
            ->assertOk();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Karim',
                'phone' => '+8801811111111',
                'address_1' => 'Street 5',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'stripe',
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame(7, $this->productA->fresh()->stock_qty);
        $this->assertSame(1, $coupon->fresh()->used_count);

        // Age placed_at past timeout (default 60 min)
        DB::table('orders')->where('id', $order->id)->update(['placed_at' => now()->subMinutes(90)]);

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $cancelledId = OrderStatus::query()->where('type', OrderStatusType::Cancelled)->value('id');
        $this->assertSame($cancelledId, $order->fresh()->order_status_id);
        $this->assertSame(10, $this->productA->fresh()->stock_qty);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }
}
