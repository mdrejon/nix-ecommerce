<?php

namespace Tests\Feature\Access;

use App\Enums\UserStatus;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Events\Vendors\VendorRegistered;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_customer_can_login_with_email_or_phone_and_redirects_by_role(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'phone' => '+8801711111111',
            'password' => Hash::make('Secret@123'),
            'status' => UserStatus::Active,
        ]);
        $customer->assignRole('customer');

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'Secret@123',
        ])->assertRedirect('/account');

        $this->assertAuthenticatedAs($customer);
        $this->assertNotNull($customer->fresh()->last_login_at);

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', [
            'email' => '+8801711111111',
            'password' => 'Secret@123',
        ])->assertRedirect('/account');

        $this->assertAuthenticatedAs($customer);
    }

    public function test_vendor_login_redirects_to_vendor_dashboard(): void
    {
        $vendorUser = User::factory()->create([
            'email' => 'seller@example.com',
            'password' => Hash::make('Secret@123'),
        ]);
        $vendorUser->assignRole('vendor');

        $this->post('/login', [
            'email' => 'seller@example.com',
            'password' => 'Secret@123',
        ])->assertRedirect('/vendor/dashboard');
    }

    public function test_banned_and_inactive_users_are_blocked_from_logging_in(): void
    {
        $banned = User::factory()->create([
            'email' => 'banned@example.com',
            'password' => Hash::make('Secret@123'),
            'status' => UserStatus::Banned,
        ]);

        $this->post('/login', [
            'email' => 'banned@example.com',
            'password' => 'Secret@123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $inactive = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => Hash::make('Secret@123'),
            'status' => UserStatus::Inactive,
        ]);

        $this->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'Secret@123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_uses_panel_view_allows_admin_and_rejects_customer(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertViewIs('panel')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Auth/Login'));

        $customer = User::factory()->create([
            'email' => 'cust@example.com',
            'password' => Hash::make('Secret@123'),
        ]);
        $customer->assignRole('customer');

        $this->post('/admin/login', [
            'email' => 'cust@example.com',
            'password' => 'Secret@123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('Secret@123'),
        ]);
        $admin->assignRole('admin');

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'Secret@123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_customer_registration_creates_user_with_customer_role(): void
    {
        $this->post('/register', [
            'name' => 'New Buyer',
            'email' => 'buyer@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect('/account');

        $user = User::where('email', 'buyer@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
    }

    public function test_seller_sign_up_creates_user_vendor_pivot_and_fires_event(): void
    {
        Event::fake([VendorRegistered::class]);

        $this->get('/seller/sign-up')
            ->assertOk()
            ->assertViewIs('storefront')
            ->assertInertia(fn (Assert $page) => $page->component('Storefront/Auth/SellerSignup'));

        $response = $this->post('/seller/sign-up', [
            'f_name' => 'Jamal',
            'l_name' => 'Uddin',
            'email' => 'jamal@shop.test',
            'phone' => '+8801811111111',
            'address' => '123 Gulshan Ave',
            'post_code' => '1212',
            'shop_name' => 'Jamal Electronics',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/vendor/dashboard');

        $user = User::where('email', 'jamal@shop.test')->firstOrFail();
        $this->assertSame('Jamal Uddin', $user->name);
        $this->assertTrue($user->hasRole('vendor'));
        $this->assertAuthenticatedAs($user);

        $vendor = DB::table('vendors')->where('slug', 'jamal-electronics')->first();
        $this->assertNotNull($vendor);
        $this->assertSame(VendorStatus::Pending->value, $vendor->status);

        $this->assertDatabaseHas('vendor_user', [
            'vendor_id' => $vendor->id,
            'user_id' => $user->id,
            'role' => VendorMemberRole::Owner->value,
        ]);

        Event::assertDispatched(VendorRegistered::class, fn (VendorRegistered $event): bool => $event->vendorId === (int) $vendor->id && $event->userId === $user->id);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create([
            'email' => 'ratelimit@example.com',
            'password' => Hash::make('Secret@123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'ratelimit@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'ratelimit@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
