<?php

namespace Tests\Feature\Settings;

use App\Enums\SymbolPosition;
use App\Enums\TextDirection;
use App\Http\Controllers\Admin\Settings\SettingsController;
use App\Models\Currency;
use App\Models\Language;
use App\Models\User;
use App\Support\Settings\MailConfigLoader;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\CurrencySeeder;
use Database\Seeders\LanguageSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SettingsAndLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            CurrencySeeder::class,
            LanguageSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    protected function tearDown(): void
    {
        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
        }

        parent::tearDown();
    }

    public function test_non_admin_cannot_access_settings(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('admin.settings.general'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->put(route('admin.settings.update', 'general'), ['site_name' => 'Hacked'])
            ->assertForbidden();
    }

    public function test_every_settings_group_saves_and_reloads(): void
    {
        $cases = [
            'general' => ['Admin/Settings/General', ['site_name' => 'NIX Pro Shop', 'company_email' => 'ops@nix.test']],
            'preference' => [
                'Admin/Settings/Preference',
                [
                    'date_format' => 'Y-m-d',
                    'default_timezone' => 'Asia/Dhaka',
                    'row_per_page' => 50,
                    'decimal_digits' => 2,
                    'symbol_position' => SymbolPosition::AfterSpace->value,
                ],
            ],
            'maintenance' => ['Admin/Settings/Maintenance', ['enabled' => false, 'message' => 'Scheduled update']],
            'email' => [
                'Admin/Settings/Email',
                [
                    'protocol' => 'log',
                    'smtp_host' => 'smtp.example.test',
                    'smtp_port' => 587,
                    'smtp_username' => 'mailer',
                    'smtp_password' => 'secret-pass',
                    'encryption' => 'tls',
                    'from_address' => 'noreply@nix.test',
                    'from_name' => 'NIX Shop',
                ],
            ],
            'verify-email' => ['Admin/Settings/VerifyEmail', ['method' => 'email', 'require_customer_email' => true]],
            'order' => ['Admin/Settings/Order', ['prefix' => 'ORD-', 'invoice_prefix' => 'INV-', 'unpaid_timeout_minutes' => 90]],
            'product' => ['Admin/Settings/Product', ['stock_threshold' => 12, 'require_approval' => true]],
            'invoice' => ['Admin/Settings/Invoice', ['company_address' => 'Dhaka, BD', 'show_tax_column' => true]],
            'api' => ['Admin/Settings/Api', ['enabled' => true, 'rate_limit' => 120]],
        ];

        foreach ($cases as $group => [$component, $payload]) {
            $this->actingAs($this->admin)
                ->put(route('admin.settings.update', $group), $payload)
                ->assertRedirect();

            $this->actingAs($this->admin)
                ->get(route("admin.settings.{$group}"))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->component($component)
                    ->where('group', $group)
                );
        }

        /** @var SettingsRepository $repo */
        $repo = app(SettingsRepository::class);
        $this->assertSame('NIX Pro Shop', $repo->get('general.site_name'));
        $this->assertSame('ORD-', $repo->get('order.prefix'));
        $this->assertSame(12, $repo->get('product.stock_threshold'));
        $this->assertSame(120, $repo->get('api.rate_limit'));
    }

    public function test_encrypted_settings_are_masked_and_preserved_when_empty(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update', 'email'), [
            'protocol' => 'smtp',
            'smtp_host' => 'mail.nix.test',
            'smtp_port' => 587,
            'smtp_username' => 'user1',
            'smtp_password' => 'top-secret-password',
            'encryption' => 'tls',
            'from_address' => 'hello@nix.test',
            'from_name' => 'NIX',
        ])->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.settings.email'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('settings.smtp_password', SettingsController::MASK)
            );

        // Resubmit with empty password => keep old encrypted value
        $this->actingAs($this->admin)->put(route('admin.settings.update', 'email'), [
            'protocol' => 'smtp',
            'smtp_host' => 'mail.nix.test',
            'smtp_port' => 587,
            'smtp_username' => 'user1',
            'smtp_password' => '',
            'encryption' => 'tls',
            'from_address' => 'hello@nix.test',
            'from_name' => 'NIX Updated',
        ])->assertRedirect();

        /** @var SettingsRepository $repo */
        $repo = app(SettingsRepository::class);
        $this->assertSame('top-secret-password', $repo->get('email.smtp_password'));

        app(MailConfigLoader::class)->apply();
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('top-secret-password', config('mail.mailers.smtp.password'));
        $this->assertSame('NIX Updated', config('mail.from.name'));
    }

    public function test_send_test_email_works_with_log_driver(): void
    {
        Mail::fake();

        $this->actingAs($this->admin)->put(route('admin.settings.update', 'email'), [
            'protocol' => 'log',
            'from_address' => 'no-reply@nix.test',
            'from_name' => 'NIX Mailer',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.settings.email.test'), [
                'to' => 'qa@nix.test',
                'subject' => 'Test',
                'message' => 'Hello',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_currency_crud_single_default_and_session_switch(): void
    {
        $this->actingAs($this->admin)->post(route('admin.currencies.store'), [
            'name' => 'Euro',
            'code' => 'eur',
            'symbol' => '€',
            'exchange_rate' => 0.008,
            'symbol_position' => SymbolPosition::Before->value,
            'decimal_places' => 2,
            'is_default' => false,
            'is_active' => true,
        ])->assertRedirect();

        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();

        // Promote EUR to default -> forces rate 1 and unsets BDT
        $this->actingAs($this->admin)->put(route('admin.currencies.update', $eur), [
            'name' => 'Euro',
            'code' => 'EUR',
            'symbol' => '€',
            'exchange_rate' => 5,
            'symbol_position' => SymbolPosition::Before->value,
            'decimal_places' => 2,
            'is_default' => true,
            'is_active' => false,
        ])->assertRedirect();

        $eur->refresh();
        $this->assertTrue($eur->is_default);
        $this->assertEquals(1.0, $eur->exchange_rate);
        $this->assertFalse(Currency::query()->where('code', 'BDT')->value('is_default'));

        // Cannot delete default currency
        $this->actingAs($this->admin)
            ->delete(route('admin.currencies.destroy', $eur))
            ->assertSessionHasErrors('currency');

        // Storefront switch persists across requests
        $this->post(route('currency.switch', 'USD'))
            ->assertRedirect()
            ->assertSessionHas('currency', 'USD');

        $this->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('settings.currency.code', 'USD')
            );
    }

    public function test_language_translations_and_rtl_locale_switch(): void
    {
        $ar = Language::query()->where('code', 'ar')->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.languages.update', $ar), [
            'name' => 'Arabic',
            'code' => 'ar',
            'flag' => '🇸🇦',
            'direction' => TextDirection::Rtl->value,
            'is_default' => false,
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAs($this->admin)->put(route('admin.languages.translations.update', $ar), [
            'translations' => [
                ['key' => 'Cart', 'value' => 'عربة التسوق'],
            ],
        ])->assertRedirect();

        $this->post(route('locale.switch', 'ar'))
            ->assertRedirect()
            ->assertSessionHas('locale', 'ar');

        $this->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('locale', 'ar')
                ->where('direction', 'rtl')
                ->where('translations.Cart', 'عربة التسوق')
            );
    }

    public function test_api_keys_and_admin_profile_password_update(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.api-keys.store'), ['name' => 'Mobile App'])
            ->assertRedirect()
            ->assertSessionHas('plain_text_token');

        $tokenId = $this->admin->tokens()->firstOrFail()->id;

        $this->actingAs($this->admin)
            ->delete(route('admin.api-keys.destroy', $tokenId))
            ->assertRedirect();

        $this->assertSame(0, $this->admin->tokens()->count());

        $this->actingAs($this->admin)->put(route('admin.profile.update'), [
            'name' => 'Super Ops',
            'email' => $this->admin->email,
            'designation' => 'Lead Admin',
        ])->assertRedirect();

        $this->assertSame('Super Ops', $this->admin->fresh()->name);

        $this->actingAs($this->admin)->put(route('admin.preference.password.update'), [
            'current_password' => 'password',
            'password' => 'NewStrongPass123!',
            'password_confirmation' => 'NewStrongPass123!',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('NewStrongPass123!', $this->admin->fresh()->password));
    }
}
