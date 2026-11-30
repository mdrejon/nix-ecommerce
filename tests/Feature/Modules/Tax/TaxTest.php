<?php

namespace Tests\Feature\Modules\Tax;

use App\Contracts\TaxCalculator;
use App\Models\User;
use App\Services\Tax\NullTaxCalculator;
use App\Support\Modules\ModuleManager;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Modules\Tax\Models\TaxClass;
use Modules\Tax\Models\TaxRate;
use Modules\Tax\Services\RateTaxCalculator;
use Tests\TestCase;

class TaxTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Country $country;

    protected State $state;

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
    }

    public function test_exclusive_inclusive_and_compound_tax_calculations(): void
    {
        $settings = app(SettingsRepository::class);
        $settings->set('tax.enabled', true);
        $settings->set('tax.prices_include_tax', false);

        $standard = TaxClass::query()->create([
            'name' => 'Standard',
            'slug' => 'standard',
            'is_default' => true,
        ]);

        // Priority 1: 10% base tax
        TaxRate::query()->create([
            'tax_class_id' => $standard->id,
            'name' => 'VAT 10%',
            'country_id' => $this->country->id,
            'rate' => 10.0,
            'priority' => 1,
            'is_compound' => false,
            'applies_to_shipping' => true,
        ]);

        // Priority 2: 5% compound surcharge on top of subtotal + base tax
        TaxRate::query()->create([
            'tax_class_id' => $standard->id,
            'name' => 'Surcharge 5%',
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
            'rate' => 5.0,
            'priority' => 2,
            'is_compound' => true,
            'applies_to_shipping' => false,
        ]);

        /** @var RateTaxCalculator $calculator */
        $calculator = app(RateTaxCalculator::class);

        // Exclusive: 100 -> base 10.00 -> running 110 -> compound 5% of 110 = 5.50 -> total 15.50
        $exclusiveTax = $calculator->forLine([
            'line_total' => 120.00,
            'discount' => 20.00,
            'tax_class_id' => $standard->id,
        ], [
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
        ]);
        $this->assertSame(15.5, $exclusiveTax);

        // Shipping tax (applies_to_shipping = true only matches VAT 10%)
        $shippingTax = $calculator->forShipping(60.00, [
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
        ]);
        $this->assertSame(6.0, $shippingTax);

        // Inclusive: 115.50 includes (10% + 5% compound) -> tax = 115.50 - 115.50 / 1.155 = 15.50
        $settings->set('tax.prices_include_tax', true);
        $inclusiveTax = $calculator->forLine([
            'line_total' => 115.50,
            'discount' => 0.0,
            'tax_class_id' => $standard->id,
        ], [
            'country_id' => $this->country->id,
            'state_id' => $this->state->id,
        ]);
        $this->assertSame(15.5, $inclusiveTax);
    }

    public function test_admin_tax_crud_and_module_disable_fallback(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.taxes.classes.store'), [
                'name' => 'Reduced Rate',
                'slug' => 'reduced-rate',
                'is_default' => true,
            ])->assertRedirect();

        $taxClass = TaxClass::query()->where('slug', 'reduced-rate')->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.taxes.rates.store', $taxClass), [
                'name' => 'BD Reduced 5%',
                'country_id' => $this->country->id,
                'rate' => 5.0,
                'priority' => 1,
                'is_compound' => false,
                'applies_to_shipping' => false,
            ])->assertRedirect();

        $this->actingAs($this->admin)
            ->put(route('admin.taxes.settings.update'), [
                'enabled' => true,
                'prices_include_tax' => false,
                'calculate_based_on' => 'shipping',
                'shipping_tax_class' => $taxClass->id,
                'rounding' => 'per_line',
                'display_totals' => 'itemized',
            ])->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.taxes.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Tax::Admin/Taxes/Index')
                ->has('classes', 1)
                ->where('settings.enabled', true)
            );

        // Product form exposes tax_classes while module enabled
        $this->actingAs($this->admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('options.tax_classes', 1));

        // Disabling module falls back to NullTaxCalculator (0 tax) and hides tax_classes
        app(ModuleManager::class)->disable('Tax');
        app()->bind(TaxCalculator::class, NullTaxCalculator::class);

        try {
            $this->assertSame(0.0, app(TaxCalculator::class)->forLine([
                'line_total' => 100.0,
                'discount' => 0.0,
                'tax_class_id' => $taxClass->id,
            ], ['country_id' => $this->country->id]));

            $this->actingAs($this->admin)
                ->get(route('admin.products.create'))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page->has('options.tax_classes', 0));
        } finally {
            app(ModuleManager::class)->enable('Tax');
        }
    }
}
