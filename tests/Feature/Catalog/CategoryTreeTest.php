<?php

namespace Tests\Feature\Catalog;

use App\Enums\CategoryViewMode;
use App\Models\Category;
use App\Models\User;
use App\Services\Catalog\CategoryTreeCache;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CategoryTreeTest extends TestCase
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

    public function test_category_creation_maintains_path_depth_and_prevents_cycles(): void
    {
        $root = Category::query()->create([
            'name' => 'Electronics',
            'view_mode' => CategoryViewMode::Grid,
        ]);

        $child = Category::query()->create([
            'name' => 'Computers',
            'parent_id' => $root->id,
        ]);

        $grandChild = Category::query()->create([
            'name' => 'Laptops',
            'parent_id' => $child->id,
        ]);

        $this->assertSame(0, $root->fresh()->depth);
        $this->assertSame((string) $root->id, $root->fresh()->path);
        $this->assertSame("{$root->id}/{$child->id}/{$grandChild->id}", $grandChild->fresh()->path);
        $this->assertSame(2, $grandChild->fresh()->depth);
        $this->assertSame([$root->id, $child->id], $grandChild->fresh()->ancestors()->pluck('id')->all());
        $this->assertSame([$child->id, $grandChild->id], $root->fresh()->descendantIds());

        // Prevent moving parent under its own grandchild
        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $root), [
                'name' => 'Electronics',
                'parent_id' => $grandChild->id,
            ])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_category_reorder_updates_hierarchy_paths_and_clears_cache(): void
    {
        $a = Category::query()->create(['name' => 'Cat A', 'sort_order' => 1]);
        $b = Category::query()->create(['name' => 'Cat B', 'sort_order' => 2]);
        $bChild = Category::query()->create(['name' => 'Cat B Child', 'parent_id' => $b->id, 'sort_order' => 1]);

        $cache = app(CategoryTreeCache::class);
        $this->assertCount(2, $cache->tree(activeOnly: false));

        // Move B (with B Child) under A and reorder
        $this->actingAs($this->admin)
            ->post(route('admin.categories.reorder'), [
                'items' => [
                    ['id' => $a->id, 'parent_id' => null, 'sort_order' => 1],
                    ['id' => $b->id, 'parent_id' => $a->id, 'sort_order' => 1],
                    ['id' => $bChild->id, 'parent_id' => $b->id, 'sort_order' => 1],
                ],
            ])
            ->assertRedirect();

        $this->assertSame("{$a->id}/{$b->id}", $b->fresh()->path);
        $this->assertSame(1, $b->fresh()->depth);
        $this->assertSame("{$a->id}/{$b->id}/{$bChild->id}", $bChild->fresh()->path);
        $this->assertSame(2, $bChild->fresh()->depth);

        $tree = $cache->tree(activeOnly: false);
        $this->assertCount(1, $tree);
        $this->assertSame($b->id, $tree[0]['children'][0]['id']);

        $this->actingAs($this->admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Categories/Index')
                ->has('tree', 1)
                ->has('options.parents', 3)
            );
    }

    public function test_category_delete_is_guarded_when_having_children_unless_reassigned(): void
    {
        $parent = Category::query()->create(['name' => 'Parent']);
        $child = Category::query()->create(['name' => 'Child', 'parent_id' => $parent->id]);
        $other = Category::query()->create(['name' => 'Other Root']);

        // Blocked without reassign_to
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $parent))
            ->assertSessionHasErrors('category');

        // Reassigned cleanly to Other Root
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $parent).'?reassign_to='.$other->id)
            ->assertRedirect();

        $this->assertSoftDeleted('categories', ['id' => $parent->id]);
        $this->assertSame($other->id, $child->fresh()->parent_id);
        $this->assertSame("{$other->id}/{$child->id}", $child->fresh()->path);

        // Leaf category without children or products deletes directly
        DB::table('category_product')->where('category_id', $child->id)->delete();
        $this->actingAs($this->admin)
            ->delete(route('admin.categories.destroy', $child))
            ->assertRedirect();
    }

    public function test_category_seeder_populates_storefront_categories(): void
    {
        $this->seed(CategorySeeder::class);

        $this->assertGreaterThanOrEqual(40, Category::query()->count());
        $this->assertDatabaseHas('categories', ['slug' => 'fashion']);
        $this->assertDatabaseHas('categories', ['slug' => 'smartphones']);
    }
}
