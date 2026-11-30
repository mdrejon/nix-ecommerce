<?php

namespace Tests\Feature\Modules\Shipping;

use App\Contracts\ShippingCalculator;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Shipping\NullShippingCalculator;
use App\Support\Modules\ModuleManager;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Modules\Shipping\Enums\FreeShippingRequirement;
use Modules\Shipping\Enums\ShippingCostType;
use Modules\Shipping\Enums\ShippingMethodType;
use Modules\Shipping\Models\ShippingClass;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\Models\ShippingZone;
use Modules\Shipping\Models\ShippingZoneLocation;
use Modules\Shipping\Services\ZoneShippingCalculator;
use Tests\TestCase;

class ShippingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Country $country;

    protected State $state;

    protected City $city;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->country = Country::query()->create([
            'name' => 'Bangladesh',
            'iso2' => 'BD',
            'iso3' => 'BGD',
            'phone_code' => '+880',
            'currency_code' => 'BDT',
            'is_active' => true,
        ]);

        $this->state = State::query()->create([
            'country_id' => $this->country->id,
            'name' => 'Dhaka',
            'is_active' => true,
        ]);

        $this->city = City::query()->create([
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
            'name' => 'Dhaka North',
            'is_active' => true,
        ]);
    }

    public function test_zone_matching_specificity_zip_patterns_and_cost_calculations(): void
    {
        $countryZone = ShippingZone::query()->create(['name' => 'Country Wide', 'is_active' => true, 'sort_order' => 1]);
        ShippingZoneLocation::query()->create([
            'zone_id' => $countryZone->id,
            'country_id' => $this->country->id,
        ]);

        $stateZone = ShippingZone::query()->create(['name' => 'Dhaka Division', 'is_active' => true, 'sort_order' => 10]);
        ShippingZoneLocation::query()->create([
            'zone_id' => $stateZone->id,
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
        ]);

        $cityZone = ShippingZone::query()->create(['name' => 'Dhaka North City', 'is_active' => true, 'sort_order' => 20]);
        ShippingZoneLocation::query()->create([
            'zone_id' => $cityZone->id,
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
            'city_id' => $this->city->id,
        ]);

        $zipZone = ShippingZone::query()->create(['name' => 'Special Zip', 'is_active' => true, 'sort_order' => 30]);
        ShippingZoneLocation::query()->create([
            'zone_id' => $zipZone->id,
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
            'city_id' => $this->city->id,
            'zip_pattern' => '1200-1299',
        ]);

        /** @var ZoneShippingCalculator $calculator */
        $calculator = app(ZoneShippingCalculator::class);

        $this->assertSame($zipZone->id, $calculator->matchZone([
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
            'city_id' => $this->city->id,
            'zip' => '1212',
        ])?->id);

        $this->assertSame($cityZone->id, $calculator->matchZone([
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
            'city_id' => $this->city->id,
            'zip' => '9999',
        ])?->id);

        $this->assertSame($stateZone->id, $calculator->matchZone([
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
        ])?->id);

        $this->assertSame($countryZone->id, $calculator->matchZone([
            'country_id' => $this->country->id,
        ])?->id);

        // Class costs + per_item calculation + free shipping threshold
        $heavyClass = ShippingClass::query()->create(['name' => 'Heavy', 'slug' => 'heavy']);

        ShippingMethod::query()->create([
            'zone_id' => $countryZone->id,
            'type' => ShippingMethodType::FlatRate,
            'name' => 'Express Item',
            'cost' => 10,
            'cost_type' => ShippingCostType::PerItem,
            'is_taxable' => true,
            'class_costs' => [(string) $heavyClass->id => 5],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        ShippingMethod::query()->create([
            'zone_id' => $countryZone->id,
            'type' => ShippingMethodType::FreeShipping,
            'name' => 'Free Over 500',
            'cost' => 0,
            'cost_type' => ShippingCostType::PerOrder,
            'free_requirement' => FreeShippingRequirement::MinAmountOrCoupon,
            'min_amount' => 500,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $quotesLow = $calculator->methodsFor([
            'vendor_id' => null,
            'subtotal' => 200,
            'items' => [
                ['qty' => 2, 'weight' => 1, 'shipping_class_id' => $heavyClass->id, 'is_available' => true],
            ],
        ], ['country_id' => $this->country->id]);

        // 2 * 10 + 2 * 5 = 30.0; Free Over 500 excluded since subtotal < 500 and no coupon
        $this->assertCount(1, $quotesLow);
        $this->assertSame(30.0, $quotesLow->first()['cost']);

        $quotesWithCoupon = $calculator->methodsFor([
            'vendor_id' => null,
            'subtotal' => 200,
            'free_shipping_coupon' => true,
            'items' => [
                ['qty' => 2, 'weight' => 1, 'shipping_class_id' => $heavyClass->id, 'is_available' => true],
            ],
        ], ['country_id' => $this->country->id]);

        $this->assertCount(2, $quotesWithCoupon);
        $this->assertTrue($quotesWithCoupon->every(fn (array $q): bool => $q['cost'] === 0.0));
    }

    public function test_admin_vendor_shipping_crud_and_checkout_quote_endpoint(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.shipping.classes.store'), [
                'name' => 'Bulky',
                'slug' => 'bulky',
            ])->assertRedirect();

        $this->actingAs($this->admin)
            ->post(route('admin.shipping.zones.store'), [
                'name' => 'National',
                'is_active' => true,
                'locations' => [
                    ['country_id' => $this->country->id],
                ],
            ])->assertRedirect(route('admin.shipping.index'));

        $zone = ShippingZone::query()->where('name', 'National')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.shipping.methods.store', $zone), [
                'type' => ShippingMethodType::FlatRate->value,
                'name' => 'Standard Courier',
                'cost' => 60,
                'cost_type' => ShippingCostType::PerOrder->value,
                'is_active' => true,
            ])->assertRedirect();

        // Product form includes shipping_classes while Shipping module is enabled
        $this->actingAs($this->admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('options.shipping_classes', 1));

        // Add item to cart & request shipping quote
        $vendor = Vendor::query()->create([
            'name' => 'Shop One',
            'slug' => 'shop-one',
            'email' => 'shop1@example.com',
            'status' => VendorStatus::Active,
        ]);

        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'code' => 'SHP000000000001',
            'name' => 'Courier Box',
            'slug' => 'courier-box',
            'type' => ProductType::Simple,
            'regular_price' => 150,
            'min_price' => 150,
            'max_price' => 150,
            'manage_stock' => true,
            'stock_qty' => 10,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
        ]);

        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->postJson(route('cart.items.store'), [
                'product_id' => $product->id,
                'qty' => 1,
            ])->assertOk();

        $this->actingAs($customer)
            ->postJson(route('checkout.shipping-quote'), [
                'country_id' => $this->country->id,
            ])
            ->assertOk()
            ->assertJsonPath('groups.0.vendor_id', $vendor->id)
            ->assertJsonPath('groups.0.methods.0.cost', 60);

        // Vendor shipping method override when enabled via settings endpoint
        $this->actingAs($this->admin)
            ->put(route('admin.shipping.settings.update'), [
                'calculator_on_cart' => true,
                'hide_cost_until_address' => false,
                'destination' => 'shipping',
                'vendor_methods' => true,
                'vendor_assign_provider' => false,
                'item_wise_tracking' => false,
            ])->assertRedirect();

        $vendorUser = User::factory()->create();
        $vendorUser->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $vendor->id,
            'user_id' => $vendorUser->id,
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($vendorUser)
            ->post(route('vendor.shipping.methods.store'), [
                'zone_id' => $zone->id,
                'type' => ShippingMethodType::FlatRate->value,
                'name' => 'Vendor Express',
                'cost' => 120,
                'cost_type' => ShippingCostType::PerOrder->value,
                'is_active' => true,
            ])->assertRedirect();

        $this->actingAs($customer)
            ->postJson(route('checkout.shipping-quote'), [
                'country_id' => $this->country->id,
            ])
            ->assertOk()
            ->assertJsonPath('groups.0.methods.0.name', 'Vendor Express')
            ->assertJsonPath('groups.0.methods.0.cost', 120);
    }

    public function test_disabling_shipping_module_falls_back_to_null_free_shipping_and_hides_classes(): void
    {
        ShippingClass::query()->create(['name' => 'Fragile', 'slug' => 'fragile']);

        // Simulate disabled module binding core NullShippingCalculator
        app(ModuleManager::class)->disable('Shipping');
        app()->bind(ShippingCalculator::class, NullShippingCalculator::class);

        try {
            $quotes = app(ShippingCalculator::class)->methodsFor([
                'vendor_id' => null,
                'subtotal' => 100,
                'items' => [],
            ], ['country_id' => $this->country->id]);

            $this->assertCount(1, $quotes);
            $this->assertSame(0.0, $quotes->first()['cost']);
            $this->assertTrue($quotes->first()['is_free']);

            $this->actingAs($this->admin)
                ->get(route('admin.products.create'))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page->has('options.shipping_classes', 0));
        } finally {
            app(ModuleManager::class)->enable('Shipping');
        }
    }
}
