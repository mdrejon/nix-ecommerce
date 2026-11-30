<?php

namespace Tests\Feature\Modules\B2B;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\QuoteStatus;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Role;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Modules\B2B\Models\ProductPriceTier;
use Modules\B2B\Models\QuoteRequest;
use Modules\GeoLocale\Models\Country;
use Tests\TestCase;

class B2bModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $vendorUser;

    protected User $retailCustomer;

    protected User $b2bCustomer;

    protected Vendor $vendor;

    protected Country $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrderStatusSeeder::class,
        ]);

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        PaymentGateway::query()->create([
            'code' => 'cod',
            'name' => 'Cash on Delivery',
            'is_active' => true,
            'supports_refund' => false,
            'sort_order' => 1,
        ]);

        Role::firstOrCreate(['name' => 'b2b-customer', 'guard_name' => 'web'], ['display_name' => 'B2B Customer', 'panel' => 'storefront']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->vendorUser = User::factory()->create();
        $this->vendorUser->assignRole('vendor');

        $this->retailCustomer = User::factory()->create();
        $this->retailCustomer->assignRole('customer');

        $this->b2bCustomer = User::factory()->create();
        $this->b2bCustomer->assignRole(['customer', 'b2b-customer']);

        $this->vendor = Vendor::query()->create([
            'name' => 'Wholesale Co',
            'slug' => 'wholesale-co',
            'email' => 'b2b@example.com',
            'status' => VendorStatus::Active,
        ]);
        $this->vendor->users()->attach($this->vendorUser->id, ['role' => 'owner']);
    }

    public function test_tier_prices_apply_at_qty_thresholds_in_cart_and_checkout_and_quotes_work(): void
    {
        $product = Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => 'B2B-PROD-1',
            'name' => 'Bulk Carton',
            'slug' => 'bulk-carton',
            'type' => ProductType::Simple,
            'regular_price' => 100,
            'min_price' => 100,
            'max_price' => 100,
            'manage_stock' => true,
            'stock_qty' => 200,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'allow_cod' => true,
        ]);

        // Vendor syncs tier prices: 10+ -> 85 (all), 20+ -> 70 (all), 10+ -> 60 (b2b group)
        $this->actingAs($this->vendorUser)->put(route('vendor.b2b.tiers.sync', $product->id), [
            'tiers' => [
                ['min_qty' => 10, 'price' => 85, 'customer_group' => null],
                ['min_qty' => 20, 'price' => 70, 'customer_group' => null],
                ['min_qty' => 10, 'price' => 60, 'customer_group' => 'b2b'],
            ],
        ])->assertRedirect();

        // Retail customer: qty 5 -> 100; qty 10 -> 85; qty 20 -> 70
        $this->actingAs($this->retailCustomer)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 5])
            ->assertOk()
            ->assertJsonPath('cart.subtotal', 500);

        $this->actingAs($this->retailCustomer)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 5]) // total 10
            ->assertOk()
            ->assertJsonPath('cart.subtotal', 850);

        $this->actingAs($this->retailCustomer)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 10]) // total 20
            ->assertOk()
            ->assertJsonPath('cart.subtotal', 1400);

        // Checkout for retail customer uses tier price 70 * 20 = 1400
        $this->actingAs($this->retailCustomer)->post(route('checkout.store'), [
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'cod',
            'same_as_billing' => true,
            'billing' => [
                'first_name' => 'Retail',
                'last_name' => 'Buyer',
                'email' => $this->retailCustomer->email,
                'phone' => '+8801711111111',
                'address_1' => 'Dhaka',
                'country_id' => $this->country->id,
                'zip' => '1207',
            ],
        ])->assertRedirect();

        $retailOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(1400.0, (float) $retailOrder->subtotal);

        // B2B customer at qty 10 gets group-specific tier price 60 * 10 = 600
        $this->actingAs($this->b2bCustomer)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 10])
            ->assertOk()
            ->assertJsonPath('cart.subtotal', 600);

        // Quote request submission & vendor status update
        $this->actingAs($this->b2bCustomer)->post(route('account.b2b.quotes.store'), [
            'product_id' => $product->id,
            'qty' => 500,
            'message' => 'Need 500 cartons next week.',
        ])->assertRedirect();

        $quote = QuoteRequest::query()->firstOrFail();
        $this->assertSame(QuoteStatus::Pending, $quote->status);

        $this->actingAs($this->vendorUser)->put(route('vendor.b2b.quotes.update', $quote->id), [
            'status' => QuoteStatus::Quoted->value,
        ])->assertRedirect();

        $this->assertSame(QuoteStatus::Quoted, $quote->fresh()->status);
        $this->actingAs($this->retailCustomer)->get(route('admin.b2b.quotes.index'))->assertForbidden();
    }

    public function test_tier_editor_and_storefront_receive_tiers_and_tiers_can_be_cleared(): void
    {
        $product = $this->makeVendorProduct('B2B-PROD-2', 'tier-editor-carton');
        $otherProduct = $this->makeVendorProduct('B2B-PROD-3', 'other-carton');
        $foreignVariation = ProductVariation::query()->create([
            'product_id' => $otherProduct->id,
            'sku' => 'OTHER-VAR',
            'regular_price' => 100,
            'stock_qty' => 5,
            'stock_status' => StockStatus::InStock,
            'is_active' => true,
        ]);

        // A variation from another product is rejected.
        $this->actingAs($this->vendorUser)->put(route('vendor.b2b.tiers.sync', $product->id), [
            'tiers' => [['variation_id' => $foreignVariation->id, 'min_qty' => 5, 'price' => 90]],
        ])->assertSessionHasErrors('tiers.0.variation_id');

        $this->actingAs($this->vendorUser)->put(route('vendor.b2b.tiers.sync', $product->id), [
            'tiers' => [
                ['min_qty' => 10, 'price' => 85, 'customer_group' => null],
                ['min_qty' => 10, 'price' => 60, 'customer_group' => 'b2b'],
            ],
        ])->assertSessionHasNoErrors();

        // The product form receives the existing tiers for the editor tab.
        $this->actingAs($this->vendorUser)
            ->get(route('vendor.products.edit', $product->code))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Products/Form')
                ->has('item.data.price_tiers', 2));

        // Retail shoppers only see public tiers; B2B customers also see their group tier.
        $this->actingAs($this->retailCustomer)
            ->get(route('products.show', $product->slug))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('product.price_tiers', 1)
                ->where('product.price_tiers.0.price', 85));

        $this->actingAs($this->b2bCustomer)
            ->get(route('products.show', $product->slug))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('product.price_tiers', 2));

        // Sending an empty list removes every tier.
        $this->actingAs($this->vendorUser)->putJson(route('vendor.b2b.tiers.sync', $product->id), ['tiers' => []])
            ->assertRedirect();

        $this->assertSame(0, ProductPriceTier::query()->where('product_id', $product->id)->count());
    }

    protected function makeVendorProduct(string $code, string $slug): Product
    {
        return Product::query()->create([
            'vendor_id' => $this->vendor->id,
            'code' => $code,
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'type' => ProductType::Simple,
            'regular_price' => 100,
            'min_price' => 100,
            'max_price' => 100,
            'manage_stock' => true,
            'stock_qty' => 200,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'allow_cod' => true,
        ]);
    }
}
