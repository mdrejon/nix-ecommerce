<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ActivityLogAndErrorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_events_are_recorded_in_activity_logs(): void
    {
        $user = User::factory()->create();

        Event::dispatch(new Login('web', $user, false));
        Event::dispatch(new Logout('web', $user));
        Event::dispatch(new Failed('web', $user, ['email' => $user->email]));

        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'user_id' => $user->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'logout', 'user_id' => $user->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed', 'user_id' => $user->id]);
        $this->assertSame(3, ActivityLog::count());
    }

    public function test_settings_seeder_populates_defaults_idempotently(): void
    {
        $this->seed(SettingsSeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->assertSame('NIX eCommerce', setting('general.site_name'));
        $this->assertSame('NIX-', setting('order.prefix'));
        $this->assertSame(10, setting('vendor.default_commission_rate'));
        $this->assertSame(500, setting('withdrawal.min_amount'));
        $this->assertTrue(setting('product.require_approval'));
    }

    public function test_non_debug_errors_render_inertia_error_page_with_matching_root_view(): void
    {
        config(['app.debug' => false]);

        $this->get('/non-existent-storefront-page')
            ->assertNotFound()
            ->assertViewIs('storefront')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Errors/Show')
                ->where('status', 404)
            );

        $customerRole = Role::create(['name' => 'customer', 'guard_name' => 'web', 'panel' => 'storefront']);
        $customer = User::factory()->create();
        $customer->assignRole($customerRole);

        $this->actingAs($customer)
            ->get('/admin/dashboard')
            ->assertForbidden()
            ->assertViewIs('panel')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Errors/Show')
                ->where('status', 403)
            );
    }
}
