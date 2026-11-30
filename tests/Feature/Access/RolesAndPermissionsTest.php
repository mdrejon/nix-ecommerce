<?php

namespace Tests\Feature\Access;

use App\Models\Role;
use App\Models\User;
use App\Policies\Concerns\HandlesVendorOwnership;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_creates_system_roles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $countAfterFirst = Role::count();
        $permCountAfterFirst = Permission::count();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame($countAfterFirst, Role::count());
        $this->assertSame($permCountAfterFirst, Permission::count());

        foreach (['super-admin', 'admin', 'vendor', 'vendor-staff', 'customer'] as $roleName) {
            $this->assertDatabaseHas('roles', [
                'name' => $roleName,
                'is_system' => true,
            ]);
        }
    }

    public function test_permissions_sync_command_creates_missing_permissions(): void
    {
        $this->artisan('permissions:sync')->assertSuccessful();

        $this->assertDatabaseHas('permissions', ['name' => 'products.view', 'guard_name' => 'web']);
        $this->assertDatabaseHas('permissions', ['name' => 'vendor.products.create', 'guard_name' => 'web']);
    }

    public function test_super_admin_passes_all_gates_via_gate_before(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super-admin');

        $this->assertTrue(Gate::forUser($superAdmin)->allows('products.approve'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('any.arbitrary.ability'));
    }

    public function test_vendor_staff_without_permission_gets_403(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        Route::middleware(['web', 'panel', 'auth', 'panel.access:vendor', 'can:vendor.products.create'])
            ->get('/vendor/_test/products-create', fn () => 'ok')
            ->name('vendor.test.products.create');
        app('router')->getRoutes()->refreshNameLookups();

        $staff = User::factory()->create();
        $staff->assignRole('vendor-staff');

        $vendorId = DB::table('vendors')->insertGetId([
            'name' => 'Shop One',
            'slug' => 'shop-one',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('vendor_user')->insert([
            'vendor_id' => $vendorId,
            'user_id' => $staff->id,
            'role' => 'staff',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // vendor-staff has vendor.products.view, NOT vendor.products.create
        $this->actingAs($staff)
            ->get('/vendor/_test/products-create')
            ->assertForbidden();
    }

    public function test_vendor_ownership_policy_pattern_isolates_vendors(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $vendorAId = DB::table('vendors')->insertGetId([
            'name' => 'Vendor A',
            'slug' => 'vendor-a',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $vendorBId = DB::table('vendors')->insertGetId([
            'name' => 'Vendor B',
            'slug' => 'vendor-b',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $vendorUser = User::factory()->create();
        $vendorUser->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $vendorAId,
            'user_id' => $vendorUser->id,
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $policy = new class
        {
            use HandlesVendorOwnership;

            public function canEdit(User $user, Model $item): bool
            {
                return $this->authorizeAdminOrVendor($user, 'products.edit', 'vendor.products.edit', $item);
            }
        };

        $ownItem = new class extends Model
        {
            protected $guarded = [];
        };
        $ownItem->vendor_id = $vendorAId;

        $otherItem = new class extends Model
        {
            protected $guarded = [];
        };
        $otherItem->vendor_id = $vendorBId;

        $this->assertTrue($policy->canEdit($vendorUser, $ownItem));
        $this->assertFalse($policy->canEdit($vendorUser, $otherItem));
    }
}
