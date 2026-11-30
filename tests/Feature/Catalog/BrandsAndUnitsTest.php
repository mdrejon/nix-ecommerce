<?php

namespace Tests\Feature\Catalog;

use App\Enums\BrandStatus;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BrandsAndUnitsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            UnitSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_brands_crud_search_and_delete_guard(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.brands.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Brands/Form'));

        $this->actingAs($this->admin)->post(route('admin.brands.store'), [
            'name' => 'Apex Wear',
            'website' => 'https://apex.example.test',
            'status' => BrandStatus::Active->value,
            'is_featured' => true,
            'sort_order' => 1,
        ])->assertRedirect(route('admin.brands.index'));

        $brand = Brand::query()->where('name', 'Apex Wear')->firstOrFail();

        $this->actingAs($this->admin)
            ->getJson(route('admin.ajax.brands', ['search' => 'Apex']))
            ->assertOk()
            ->assertJsonFragment(['id' => $brand->id, 'name' => 'Apex Wear']);

        // Simulate product referencing this brand -> delete blocked without confirm=1
        $productId = DB::table('products')->insertGetId([
            'code' => 'ABC123456789012',
            'name' => 'Sample Shoe',
            'slug' => 'sample-shoe',
            'brand_id' => $brand->id,
            'type' => 'simple',
            'regular_price' => 100,
            'min_price' => 100,
            'max_price' => 100,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.brands.destroy', $brand))
            ->assertSessionHasErrors('brand');

        $this->actingAs($this->admin)
            ->delete(route('admin.brands.destroy', $brand).'?confirm=1')
            ->assertRedirect(route('admin.brands.index'));

        $this->assertSoftDeleted('brands', ['id' => $brand->id]);
        $this->assertNull(DB::table('products')->where('id', $productId)->value('brand_id'));
    }

    public function test_units_crud_single_default_and_delete_guard(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.units.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Units/Index'));

        $this->actingAs($this->admin)->post(route('admin.units.store'), [
            'name' => 'Dozen',
            'abbr' => 'doz',
            'is_default' => true,
            'is_active' => true,
        ])->assertRedirect();

        $dozen = Unit::query()->where('abbr', 'doz')->firstOrFail();
        $this->assertTrue($dozen->is_default);
        $this->assertFalse(Unit::query()->where('abbr', 'pc')->value('is_default'));

        // Cannot delete default unit
        $this->actingAs($this->admin)
            ->delete(route('admin.units.destroy', $dozen))
            ->assertSessionHasErrors('unit');

        // Delete non-default unused unit succeeds
        $pc = Unit::query()->where('abbr', 'pc')->firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('admin.units.destroy', $pc))
            ->assertRedirect();

        $this->assertDatabaseMissing('units', ['id' => $pc->id]);
    }
}
