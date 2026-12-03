<?php

namespace Tests\Feature\Access;

use App\Enums\UserStatus;
use App\Http\Controllers\Admin\Settings\SettingsController;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Laravel\Socialite\Contracts\User as SocialiteUserContract;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_disabled_or_unknown_provider_returns_404(): void
    {
        $this->get(route('auth.social.redirect', 'google'))->assertNotFound();
        $this->get(route('auth.social.callback', 'google'))->assertNotFound();
        $this->get(route('auth.social.redirect', 'unknown'))->assertNotFound();
    }

    public function test_login_page_lists_only_enabled_social_providers(): void
    {
        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page->where('settings.social_login', []));

        app(SettingsRepository::class)->set('sso.google_enabled', true);

        $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page->where('settings.social_login', ['google']));
    }

    public function test_admin_can_configure_sso_and_secrets_are_masked(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.sso.update'), [
            'google_enabled' => true,
            'google_client_id' => 'google-cid',
            'google_client_secret' => 'google-secret-value',
            'facebook_enabled' => false,
        ])->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.settings.sso.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Settings/Sso')
                ->where('settings.google_client_secret', SettingsController::MASK)
            );

        // Resubmit empty secret => keeps existing encrypted secret
        $this->actingAs($this->admin)->put(route('admin.settings.sso.update'), [
            'google_enabled' => true,
            'google_client_id' => 'google-cid-2',
            'google_client_secret' => '',
        ])->assertRedirect();

        $this->assertSame(
            'google-secret-value',
            app(SettingsRepository::class)->get('sso.google_client_secret'),
        );
    }

    public function test_mocked_socialite_callback_creates_customer_and_links_verified_existing_user(): void
    {
        $settings = app(SettingsRepository::class);
        $settings->set('sso.google_enabled', true);
        $settings->set('sso.google_client_id', 'cid');
        $settings->set('sso.google_client_secret', 'csecret', encrypt: true);

        $abstractUser = Mockery::mock(SocialiteUserContract::class);
        $abstractUser->shouldReceive('getId')->andReturn('g-1001');
        $abstractUser->shouldReceive('getEmail')->andReturn('social.new@nix.test');
        $abstractUser->shouldReceive('getName')->andReturn('Social Buyer');
        $abstractUser->token = 'tok-1';

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf();
        Socialite::shouldReceive('user')
            ->once()
            ->andReturn($abstractUser);

        $this->get(route('auth.social.callback', 'google'))
            ->assertRedirect('/');

        $newUser = User::query()->where('email', 'social.new@nix.test')->firstOrFail();
        $this->assertAuthenticatedAs($newUser);
        $this->assertTrue($newUser->hasRole('customer'));
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $newUser->id,
            'provider' => 'google',
            'provider_user_id' => 'g-1001',
        ]);

        // Log out and test linking by verified email for an existing user
        auth()->logout();
        $existing = User::factory()->create([
            'email' => 'verified.buyer@nix.test',
            'email_verified_at' => now(),
            'status' => UserStatus::Active,
        ]);
        $existing->assignRole('customer');

        $secondSocialUser = Mockery::mock(SocialiteUserContract::class);
        $secondSocialUser->shouldReceive('getId')->andReturn('g-2002');
        $secondSocialUser->shouldReceive('getEmail')->andReturn('verified.buyer@nix.test');
        $secondSocialUser->shouldReceive('getName')->andReturn('Existing Buyer');
        $secondSocialUser->token = 'tok-2';

        Socialite::shouldReceive('driver')
            ->with('google')
            ->andReturnSelf();
        Socialite::shouldReceive('user')
            ->once()
            ->andReturn($secondSocialUser);

        $this->get(route('auth.social.callback', 'google'))
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, SocialAccount::query()->where('user_id', $existing->id)->count());
    }
}
