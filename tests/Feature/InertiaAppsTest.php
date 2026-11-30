<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InertiaAppsTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_home_uses_storefront_root_view_and_shared_props(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('storefront');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Home')
            ->has('auth')
            ->has('cart')
            ->has('wishlist')
            ->has('settings')
            ->has('menus')
            ->has('ziggy')
        );
    }

    public function test_admin_dashboard_uses_panel_root_view_and_shared_props(): void
    {
        $role = Role::create([
            'name' => 'admin',
            'guard_name' => 'web',
            'display_name' => 'Admin',
            'panel' => 'admin',
            'is_system' => true,
        ]);

        $admin = User::factory()->create();
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertViewIs('panel');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('panel', 'admin')
            ->has('auth.user')
            ->has('menu')
            ->has('settings')
            ->has('notifications')
        );
    }

    public function test_vendor_dashboard_allows_active_and_pending_vendors(): void
    {
        $vendorRole = Role::create([
            'name' => 'vendor',
            'guard_name' => 'web',
            'display_name' => 'Vendor',
            'panel' => 'vendor',
            'is_system' => true,
        ]);

        $user = User::factory()->create();
        $user->assignRole($vendorRole);

        $vendorId = DB::table('vendors')->insertGetId([
            'name' => 'Test Shop',
            'slug' => 'test-shop',
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('vendor_user')->insert([
            'vendor_id' => $vendorId,
            'user_id' => $user->id,
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get('/vendor/dashboard')
            ->assertOk()
            ->assertViewIs('panel')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vendor/Dashboard')
                ->where('panel', 'vendor')
                ->where('auth.vendor.status', 'pending')
            );
    }

    public function test_customer_gets_403_on_admin_and_vendor_panels(): void
    {
        $customerRole = Role::create([
            'name' => 'customer',
            'guard_name' => 'web',
            'display_name' => 'Customer',
            'panel' => 'storefront',
            'is_system' => true,
        ]);

        $customer = User::factory()->create();
        $customer->assignRole($customerRole);

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/vendor/dashboard')->assertForbidden();
    }
}
