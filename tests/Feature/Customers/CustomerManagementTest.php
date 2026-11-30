<?php

namespace Tests\Feature\Customers;

use App\Enums\UserStatus;
use App\Models\User;
use App\Models\VendorCustomer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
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

    public function test_admin_can_crud_customers_filter_and_update_status(): void
    {
        $this->actingAs($this->admin)->post(route('admin.customers.store'), [
            'name' => 'Rahim Buyer',
            'email' => 'rahim@nix.test',
            'phone' => '01711112222',
            'status' => UserStatus::Active->value,
        ])->assertRedirect();

        $customer = User::query()->where('email', 'rahim@nix.test')->firstOrFail();
        $this->assertTrue($customer->hasRole('customer'));

        $this->actingAs($this->admin)
            ->get(route('admin.customers.index', ['search' => 'Rahim']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Customers/Index')
                ->has('items.data', 1)
                ->where('items.data.0.email', 'rahim@nix.test')
            );

        $this->actingAs($this->admin)
            ->patch(route('admin.customers.status', $customer), ['status' => UserStatus::Banned->value])
            ->assertRedirect();

        $this->assertSame(UserStatus::Banned, $customer->fresh()->status);

        $this->actingAs($this->admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $customer->id]);
    }

    public function test_vendor_sees_only_own_customers_and_can_only_edit_self_created(): void
    {
        $vendorUser1 = User::factory()->create();
        $vendorUser1->assignRole('vendor');
        $vendor1Id = DB::table('vendors')->insertGetId([
            'name' => 'Shop One',
            'slug' => 'shop-one',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('vendor_user')->insert(['vendor_id' => $vendor1Id, 'user_id' => $vendorUser1->id, 'role' => 'owner', 'created_at' => now(), 'updated_at' => now()]);

        $vendorUser2 = User::factory()->create();
        $vendorUser2->assignRole('vendor');
        $vendor2Id = DB::table('vendors')->insertGetId([
            'name' => 'Shop Two',
            'slug' => 'shop-two',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('vendor_user')->insert(['vendor_id' => $vendor2Id, 'user_id' => $vendorUser2->id, 'role' => 'owner', 'created_at' => now(), 'updated_at' => now()]);

        // Vendor 1 creates POS customer
        $this->actingAs($vendorUser1)->post(route('vendor.customers.store'), [
            'name' => 'POS Buyer',
            'email' => 'pos@nix.test',
        ])->assertRedirect();

        $posBuyer = User::query()->where('email', 'pos@nix.test')->firstOrFail();

        // Another customer attached to Vendor 1 via order (created_by_vendor = false)
        $orderBuyer = User::factory()->create(['name' => 'Order Buyer']);
        $orderBuyer->assignRole('customer');
        VendorCustomer::attachOnOrder($vendor1Id, $orderBuyer->id);

        // Vendor 1 sees 2 customers
        $this->actingAs($vendorUser1)
            ->get(route('vendor.customers.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Vendor/Customers/Index')
                ->has('items.data', 2)
            );

        // Vendor 1 can edit POS Buyer (created_by_vendor = true)
        $this->actingAs($vendorUser1)
            ->put(route('vendor.customers.update', $posBuyer), [
                'name' => 'POS Buyer Updated',
                'email' => 'pos@nix.test',
            ])
            ->assertRedirect();

        $this->assertSame('POS Buyer Updated', $posBuyer->fresh()->name);

        // Vendor 1 CANNOT edit Order Buyer (created_by_vendor = false) -> 403
        $this->actingAs($vendorUser1)
            ->put(route('vendor.customers.update', $orderBuyer), [
                'name' => 'Hacked',
                'email' => $orderBuyer->email,
            ])
            ->assertForbidden();

        // Vendor 2 sees 0 customers and cannot edit Vendor 1's POS Buyer -> 403
        $this->actingAs($vendorUser2)
            ->get(route('vendor.customers.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 0));

        $this->actingAs($vendorUser2)
            ->put(route('vendor.customers.update', $posBuyer), [
                'name' => 'Cross Shop Edit',
                'email' => 'pos@nix.test',
            ])
            ->assertForbidden();
    }
}
