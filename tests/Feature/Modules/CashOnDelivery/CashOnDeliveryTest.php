<?php

namespace Tests\Feature\Modules\CashOnDelivery;

use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Events\Orders\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\CashOnDelivery\Database\Seeders\CashOnDeliverySeeder;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class CashOnDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Country $country;

    protected Vendor $vendorA;

    protected Vendor $vendorB;

    protected Product $physicalCodProduct;

    protected Product $noCodProduct;

    protected Product $digitalProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
            CashOnDeliverySeeder::class,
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
            'name' => 'Alpha Goods',
            'slug' => 'alpha-goods',
            'email' => 'alpha@example.com',
            'status' => VendorStatus::Active,
        ]);

        $this->vendorB = Vendor::query()->create([
            'name' => 'Beta Goods',
            'slug' => 'beta-goods',
            'email' => 'beta@example.com',
            'status' => VendorStatus::Active,
        ]);

        $this->physicalCodProduct = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'COD000000000001',
            'name' => 'Cotton T-Shirt',
            'slug' => 'cotton-t-shirt',
            'type' => ProductType::Simple,
            'sku' => 'COD-TS',
            'regular_price' => 300,
            'min_price' => 300,
            'max_price' => 300,
            'allow_cod' => true,
            'manage_stock' => true,
            'stock_qty' => 20,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->noCodProduct = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'COD000000000002',
            'name' => 'Prepaid Custom Sofa',
            'slug' => 'prepaid-custom-sofa',
            'type' => ProductType::Simple,
            'sku' => 'NOCOD-1',
            'regular_price' => 400,
            'min_price' => 400,
            'max_price' => 400,
            'allow_cod' => false,
            'manage_stock' => true,
            'stock_qty' => 5,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->digitalProduct = Product::query()->create([
            'vendor_id' => $this->vendorA->id,
            'code' => 'COD000000000003',
            'name' => 'Software License Key',
            'slug' => 'software-license-key',
            'type' => ProductType::Simple,
            'is_virtual' => true,
            'is_downloadable' => true,
            'sku' => 'DIG-COD',
            'regular_price' => 150,
            'min_price' => 150,
            'max_price' => 150,
            'allow_cod' => true,
            'manage_stock' => true,
            'stock_qty' => 50,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_cod_is_hidden_when_product_disallows_cod_or_is_digital_or_exceeds_max_amount(): void
    {
        // Cart with physical COD product -> COD visible
        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->physicalCodProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('payment_methods', 1)
                ->where('payment_methods.0.code', 'cod')
            );

        // Max COD limit 200 hides COD when subtotal = 300
        app(SettingsRepository::class)->set('order.cod_max_amount', 200);
        $this->actingAs($this->customer)->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('payment_methods', 0));
        app(SettingsRepository::class)->set('order.cod_max_amount', 10000);

        // Adding allow_cod = false product hides COD on checkout & rejects POST /checkout with cod
        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->noCodProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('payment_methods', 0));

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Kamal',
                'phone' => '+8801711111111',
                'address_1' => 'Dhanmondi',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'cod',
        ])->assertSessionHasErrors('payment_method');

        // Clear cart and test digital item hides COD too
        $this->actingAs($this->customer)->delete(route('cart.clear'))->assertRedirect();
        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->digitalProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->get(route('checkout.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('payment_methods', 0));
    }

    public function test_cod_places_order_in_processing_and_marks_paid_automatically_on_delivery(): void
    {
        $secondCodProduct = Product::query()->create([
            'vendor_id' => $this->vendorB->id,
            'code' => 'COD000000000004',
            'name' => 'Canvas Backpack',
            'slug' => 'canvas-backpack',
            'type' => ProductType::Simple,
            'sku' => 'COD-BP',
            'regular_price' => 500,
            'min_price' => 500,
            'max_price' => 500,
            'allow_cod' => true,
            'manage_stock' => true,
            'stock_qty' => 15,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $this->physicalCodProduct->id,
            'qty' => 1,
        ])->assertRedirect();
        $this->actingAs($this->customer)->post(route('cart.items.store'), [
            'product_id' => $secondCodProduct->id,
            'qty' => 1,
        ])->assertRedirect();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'billing' => [
                'first_name' => 'Kamal',
                'phone' => '+8801711111111',
                'address_1' => 'Mirpur',
                'country_id' => $this->country->id,
            ],
            'same_as_billing' => true,
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::query()->with(['status', 'subOrders.status'])->firstOrFail();
        $this->assertSame(OrderStatusType::Processing, $order->status->type);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);

        $payment = Payment::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertSame(PaymentRecordStatus::Pending, $payment->status);

        $processingStatus = OrderStatus::query()->where('type', OrderStatusType::Processing)->firstOrFail();
        $deliveredStatus = OrderStatus::query()->where('type', OrderStatusType::Delivered)->firstOrFail();

        // Only first sub-order delivered -> order stays unpaid
        $subA = $order->subOrders[0];
        $subB = $order->subOrders[1];
        $subA->update(['order_status_id' => $deliveredStatus->id]);
        OrderStatusChanged::dispatch($order, $subA, $processingStatus, $deliveredStatus);

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        // Second sub-order delivered -> order & payment automatically marked paid
        $subB->update(['order_status_id' => $deliveredStatus->id]);
        OrderStatusChanged::dispatch($order, $subB, $processingStatus, $deliveredStatus);

        $order->refresh();
        $payment->refresh();

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame((float) $order->grand_total, (float) $order->paid_total);
        $this->assertSame(PaymentRecordStatus::Succeeded, $payment->status);
    }
}
