<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\Menu\MenuRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MenuRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_registry_filters_by_permission_route_and_builds_hierarchy(): void
    {
        Route::get('/_test/admin/a', fn () => 'a')->name('test.admin.a');
        Route::get('/_test/admin/b', fn () => 'b')->name('test.admin.b');
        app('router')->getRoutes()->refreshNameLookups();

        Permission::create(['name' => 'perm.a', 'guard_name' => 'web']);
        Permission::create(['name' => 'perm.b', 'guard_name' => 'web']);

        $role = Role::create(['name' => 'staff', 'guard_name' => 'web', 'panel' => 'admin']);
        $role->givePermissionTo('perm.a');

        $user = User::factory()->create();
        $user->assignRole($role);

        $menu = new MenuRegistry;
        $menu->add('admin', ['key' => 'group', 'label' => 'Group', 'order' => 10]);
        $menu->add('admin', ['key' => 'a', 'parent' => 'group', 'label' => 'Item A', 'route' => 'test.admin.a', 'permission' => 'perm.a', 'order' => 2]);
        $menu->add('admin', ['key' => 'b', 'parent' => 'group', 'label' => 'Item B', 'route' => 'test.admin.b', 'permission' => 'perm.b', 'order' => 1]);
        $menu->add('admin', ['key' => 'missing', 'parent' => 'group', 'label' => 'Missing Route', 'route' => 'does.not.exist', 'order' => 3]);

        $built = $menu->build('admin', $user);

        $this->assertCount(1, $built);
        $this->assertSame('group', $built[0]['key']);
        $this->assertCount(1, $built[0]['children']);
        $this->assertSame('a', $built[0]['children'][0]['key']);
    }

    public function test_only_the_matching_sibling_is_marked_active(): void
    {
        Route::get('/_test/users', fn () => 'list')->name('test.users.index');
        Route::get('/_test/users/create', fn () => 'create')->name('test.users.create');
        app('router')->getRoutes()->refreshNameLookups();

        $menu = new MenuRegistry;
        $menu->add('admin', ['key' => 'create', 'label' => 'Add User', 'route' => 'test.users.create', 'order' => 1]);
        $menu->add('admin', ['key' => 'list', 'label' => 'All Users', 'route' => 'test.users.index', 'active' => ['test.users.index', 'test.users.edit'], 'order' => 2]);

        $this->get('/_test/users/create');
        $built = collect($menu->build('admin'))->pluck('active', 'key');

        $this->assertTrue($built['create']);
        $this->assertFalse($built['list']);
    }
}
