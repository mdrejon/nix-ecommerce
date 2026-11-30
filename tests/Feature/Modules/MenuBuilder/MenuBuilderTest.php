<?php

namespace Tests\Feature\Modules\MenuBuilder;

use App\Enums\MenuItemType;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Modules\MenuBuilder\Database\Seeders\MenuSeeder;
use Modules\MenuBuilder\Models\Menu;
use Modules\MenuBuilder\Services\MenuCache;
use Tests\TestCase;

class MenuBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            MenuSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_menu_builder_saves_nested_tree_clears_cache_and_hides_deleted_linkables(): void
    {
        $cat = Category::query()->create(['name' => 'Electronics', 'is_active' => true]);
        $subCat = Category::query()->create(['name' => 'Cameras', 'parent_id' => $cat->id, 'is_active' => true]);
        $deadCat = Category::query()->create(['name' => 'Removed Cat', 'is_active' => true]);

        $header = Menu::query()->where('location', 'header')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.menus.index', ['location' => 'header']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('MenuBuilder::Admin/Menus/Builder')
                ->where('menu.location', 'header')
                ->has('menus', 7)
            );

        $this->actingAs($this->admin)->put(route('admin.menus.update', $header), [
            'items' => [
                [
                    'label' => 'Electronics',
                    'type' => MenuItemType::Category->value,
                    'linkable_id' => $cat->id,
                    'is_active' => true,
                    'children' => [
                        [
                            'label' => 'Cameras',
                            'type' => MenuItemType::Category->value,
                            'linkable_id' => $subCat->id,
                            'is_active' => true,
                        ],
                    ],
                ],
                [
                    'label' => 'Ghost Link',
                    'type' => MenuItemType::Category->value,
                    'linkable_id' => $deadCat->id,
                    'is_active' => true,
                ],
            ],
        ])->assertRedirect();

        // Storefront receives cached nested items
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('menus.header', 2)
                ->where('menus.header.0.label', 'Electronics')
                ->where('menus.header.0.children.0.url', '/search-products?categories='.$subCat->slug)
            );

        // Soft-delete deadCat -> rebuild cache via version bump / clear or re-save? Note B-22a says:
        // "deleted linkable -> item hidden on storefront; cache cleared on save"
        $deadCat->delete();
        app(MenuCache::class)->forgetAll();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('menus.header', 1)
                ->where('menus.header.0.label', 'Electronics')
            );
    }
}
