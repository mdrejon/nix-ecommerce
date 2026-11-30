<?php

namespace Tests\Feature\Access;

use App\Enums\Panel;
use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Impersonation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminUsersRolesImpersonationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create(['name' => 'Root Super']);
        $this->superAdmin->assignRole('super-admin');

        $this->admin = User::factory()->create(['name' => 'Staff Admin']);
        $this->admin->assignRole('admin');
    }

    public function test_non_admin_cannot_access_user_and_role_management(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.roles.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_users_with_guards(): void
    {
        $staffRole = Role::query()->where('name', 'admin')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'New Manager',
            'email' => 'manager@nix.test',
            'phone' => '01700001122',
            'password' => 'SecretPass123!',
            'status' => UserStatus::Active->value,
            'designation' => 'Operations Manager',
            'roles' => [$staffRole->id],
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'manager@nix.test')->firstOrFail();
        $this->assertTrue($created->hasRole('admin'));

        // Cannot delete yourself
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHasErrors('user');

        // Cannot delete the last super-admin
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->superAdmin))
            ->assertSessionHasErrors('user');

        // Cannot strip super-admin role from last super-admin
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->superAdmin), [
            'name' => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'status' => UserStatus::Active->value,
            'roles' => [$staffRole->id],
        ])->assertSessionHasErrors('roles');

        // Can delete regular staff user
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $created))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $created->id]);
    }

    public function test_roles_crud_allows_custom_roles_and_protects_system_roles(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Roles/Index')
                ->has('permissionGroups')
            );

        $this->actingAs($this->admin)->post(route('admin.roles.store'), [
            'name' => 'catalog-editor',
            'display_name' => 'Catalog Editor',
            'panel' => Panel::Admin->value,
            'permissions' => ['products.view', 'products.edit'],
        ])->assertRedirect();

        $custom = Role::query()->where('name', 'catalog-editor')->firstOrFail();
        $this->assertFalse($custom->is_system);
        $this->assertTrue($custom->hasPermissionTo('products.edit'));

        // System role cannot be deleted
        $systemRole = Role::query()->where('name', 'customer')->firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('admin.roles.destroy', $systemRole))
            ->assertSessionHasErrors('role');

        // Custom role can be updated & deleted
        $this->actingAs($this->admin)->put(route('admin.roles.update', $custom), [
            'name' => 'catalog-editor',
            'display_name' => 'Senior Catalog Editor',
            'panel' => Panel::Admin->value,
            'permissions' => ['products.view'],
        ])->assertRedirect();

        $this->assertSame('Senior Catalog Editor', $custom->fresh()->display_name);

        $this->actingAs($this->admin)
            ->delete(route('admin.roles.destroy', $custom))
            ->assertRedirect();

        $this->assertDatabaseMissing('roles', ['id' => $custom->id]);
    }

    public function test_activity_log_and_user_ledger_pages_render(): void
    {
        ActivityLog::query()->create([
            'user_id' => $this->admin->id,
            'action' => 'user.login',
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.activity', ['userId' => $this->admin->id]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Users/Activity')
                ->where('items.data.0.action', 'user.login')
            );

        $this->actingAs($this->admin)
            ->get(route('admin.users.ledger', $this->admin))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Users/Ledger')
                ->where('transactions.total', 0)
            );
    }

    public function test_admin_can_impersonate_customer_and_leave_but_cannot_impersonate_admins(): void
    {
        $customer = User::factory()->create(['status' => UserStatus::Active]);
        $customer->assignRole('customer');

        // Cannot impersonate another admin or self
        $this->actingAs($this->admin)
            ->post(route('admin.impersonate.start', $this->superAdmin))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('admin.impersonate.start', $this->admin))
            ->assertForbidden();

        // Impersonate customer
        $this->actingAs($this->admin)
            ->post(route('admin.impersonate.start', $customer))
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($customer);
        $this->assertDatabaseHas('impersonations', [
            'impersonator_id' => $this->admin->id,
            'impersonated_id' => $customer->id,
            'ended_at' => null,
        ]);

        // Storefront shares impersonating=true while admin routes are blocked as customer
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('impersonating', true));

        // Leave impersonation restores admin session & marks ended_at
        $this->post(route('impersonate.leave'))
            ->assertRedirect(route('admin.users.index'));

        $this->assertAuthenticatedAs($this->admin);
        $record = Impersonation::query()->firstOrFail();
        $this->assertNotNull($record->ended_at);
    }
}
