<?php

namespace Tests\Feature\Modules\GeoLocale;

use App\Enums\TransferStatus;
use App\Models\DataTransfer;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Modules\GeoLocale\Database\Seeders\LocationSeeder;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Tests\TestCase;

class GeoLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            LocationSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_seeder_populates_countries_and_bangladesh_divisions_and_districts(): void
    {
        $this->assertGreaterThanOrEqual(240, Country::query()->count());

        $bangladesh = Country::query()->where('iso2', 'BD')->firstOrFail();
        $this->assertSame(8, $bangladesh->states()->count());
        $this->assertSame(64, $bangladesh->cities()->count());

        // Seeder is idempotent
        $this->seed(LocationSeeder::class);
        $this->assertSame(64, $bangladesh->cities()->count());
    }

    public function test_public_dependent_dropdown_endpoints_return_active_locations(): void
    {
        $bangladesh = Country::query()->where('iso2', 'BD')->firstOrFail();
        $dhakaDivision = State::query()
            ->where('country_id', $bangladesh->id)
            ->where('name', 'Dhaka')
            ->firstOrFail();

        $this->getJson(route('ajax.locations.countries'))
            ->assertOk()
            ->assertJsonFragment(['iso2' => 'BD', 'name' => 'Bangladesh']);

        $this->getJson(route('ajax.locations.states', ['country_id' => $bangladesh->id]))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Dhaka'])
            ->assertJsonFragment(['name' => 'Sylhet']);

        $this->getJson(route('ajax.locations.cities', ['state_id' => $dhakaDivision->id]))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Dhaka'])
            ->assertJsonFragment(['name' => 'Gazipur']);
    }

    public function test_location_resolver_uses_cf_ip_country_header_and_default_fallback(): void
    {
        $this->getJson(route('ajax.locations.detected'), ['CF-IPCountry' => 'US'])
            ->assertOk()
            ->assertJsonPath('data.iso2', 'US');

        $this->actingAs($this->admin)->put(route('admin.geolocale.update'), [
            'default_country' => 'BD',
            'detect_by_ip' => false,
        ])->assertRedirect();

        $this->getJson(route('ajax.locations.detected'), ['CF-IPCountry' => 'US'])
            ->assertOk()
            ->assertJsonPath('data.iso2', 'BD');
    }

    public function test_admin_can_crud_locations_and_update_address_settings(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('admin.locations.countries.index'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.locations.countries.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('GeoLocale::Admin/Countries/Index'));

        $this->actingAs($this->admin)->post(route('admin.locations.countries.store'), [
            'name' => 'Testland',
            'iso2' => 'TL',
            'iso3' => 'TST',
            'phone_code' => '999',
            'currency_code' => 'USD',
            'is_active' => true,
        ])->assertRedirect();

        $country = Country::query()->where('iso2', 'TL')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.locations.states.store'), [
            'country_id' => $country->id,
            'name' => 'North State',
            'code' => 'NS',
            'is_active' => true,
        ])->assertRedirect();

        $state = State::query()->where('country_id', $country->id)->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.locations.cities.store'), [
            'state_id' => $state->id,
            'name' => 'Test City',
            'is_active' => true,
        ])->assertRedirect();

        $city = City::query()->where('state_id', $state->id)->firstOrFail();
        $this->assertSame('Test City', $city->name);

        $this->actingAs($this->admin)->put(route('admin.address.settings.update'), [
            'first_name_visible' => true,
            'first_name_required' => true,
            'city_visible' => true,
            'city_required' => true,
            'city_input_type' => 'dropdown',
        ])->assertRedirect();

        $this->assertSame('dropdown', app(SettingsRepository::class)->get('address.city_input_type'));
    }

    public function test_admin_csv_import_processes_cities_transfer(): void
    {
        Storage::fake('local');

        $csv = "country_iso2,state_name,name\nBD,Dhaka,Savar\nBD,Dhaka,Keraniganj\n";
        $file = UploadedFile::fake()->createWithContent('cities.csv', $csv);

        $this->actingAs($this->admin)->post(route('admin.locations.import.store'), [
            'entity' => 'cities',
            'file' => $file,
        ])->assertRedirect();

        $transfer = DataTransfer::query()->latest('id')->firstOrFail();
        $this->assertSame(TransferStatus::Completed, $transfer->status);
        $this->assertSame(2, $transfer->processed_rows);
        $this->assertDatabaseHas('cities', ['name' => 'Savar']);
        $this->assertDatabaseHas('cities', ['name' => 'Keraniganj']);
    }
}
