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
use Illuminate\Support\Facades\Route;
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

    public function test_login_ignores_a_remembered_url_from_a_panel_the_user_cannot_open(): void
    {
        $admin = User::factory()->create(['email' => 'boss@example.com', 'password' => Hash::make('Secret@123'), 'status' => UserStatus::Active]);
        $admin->assignRole('super-admin');
        $customer = User::factory()->create(['email' => 'buyer@example.com', 'password' => Hash::make('Secret@123'), 'status' => UserStatus::Active]);
        $customer->assignRole('customer');

        // A guest hits the vendor panel first, then signs in as admin: go to the admin dashboard, not a 403.
        $this->get('/vendor/dashboard')->assertRedirect();
        $this->post(route('admin.login.store'), ['email' => 'boss@example.com', 'password' => 'Secret@123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));

        // A remembered admin URL is still honoured.
        $this->get('/admin/products')->assertRedirect();
        $this->post(route('admin.login.store'), ['email' => 'boss@example.com', 'password' => 'Secret@123'])
            ->assertRedirect(url('/admin/products'));
        $this->post(route('admin.logout'));

        // A customer who once opened /admin lands on their account.
        $this->get('/admin/dashboard');
        $this->post('/login', ['email' => 'buyer@example.com', 'password' => 'Secret@123'])
            ->assertRedirect(route('account.dashboard'));
    }

    public function test_panel_users_signing_in_on_the_storefront_go_straight_to_their_dashboard(): void
    {
        $admin = User::factory()->create(['email' => 'boss@example.com', 'password' => Hash::make('Secret@123'), 'status' => UserStatus::Active]);
        $admin->assignRole('super-admin');
        $customer = User::factory()->create(['email' => 'buyer@example.com', 'password' => Hash::make('Secret@123'), 'status' => UserStatus::Active]);
        $customer->assignRole('customer');

        // A storefront page remembered before login is ignored for back-office users...
        $this->get('/account/orders')->assertRedirect();
        $this->post('/login', ['email' => 'boss@example.com', 'password' => 'Secret@123'])
            ->assertRedirect(route('admin.dashboard'));

        // ...and a signed-in admin opening the login page again lands on the admin dashboard.
        $this->get('/login')->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        // Customers still go back to the page they wanted.
        $this->get('/account/orders')->assertRedirect();
        $this->post('/login', ['email' => 'buyer@example.com', 'password' => 'Secret@123'])
            ->assertRedirect(url('/account/orders'));
    }

    public function test_delivery_man_login_redirects_to_delivery_panel(): void
    {
        if (! Route::has('delivery.index')) {
            $this->markTestSkipped('Delivery module is disabled.');
        }

        $rider = User::factory()->create(['email' => 'rider@example.com', 'password' => Hash::make('Secret@123'), 'status' => UserStatus::Active]);
        $rider->assignRole('delivery-man');

        $this->post('/login', ['email' => 'rider@example.com', 'password' => 'Secret@123'])
            ->assertRedirect(route('delivery.index'));
    }

    public function test_public_sign_up_is_closed_by_default(): void
    {
        $this->get('/register')->assertRedirect(route('login'));
        $this->get('/seller/sign-up')->assertRedirect(route('login'));

        $this->post('/register', [
            'name' => 'New Buyer',
            'email' => 'buyer@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertForbidden();

        $this->post('/seller/sign-up', [
            'f_name' => 'Jamal',
            'l_name' => 'Uddin',
            'email' => 'jamal@shop.test',
            'phone' => '+8801811111111',
            'address' => '123 Gulshan Ave',
            'shop_name' => 'Jamal Electronics',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertForbidden();

        $this->assertDatabaseCount('users', 0);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('settings.registration.customer', false)
            ->where('settings.registration.seller', false)
            ->where('settings.social_login', [])
        );
    }

    public function test_customer_registration_creates_user_with_customer_role(): void
    {
        config(['fortify.registration.customer' => true]);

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
        config(['fortify.registration.seller' => true]);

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
