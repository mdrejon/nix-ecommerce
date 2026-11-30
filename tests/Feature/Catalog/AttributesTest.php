<?php

namespace Tests\Feature\Catalog;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AttributesTest extends TestCase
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

    public function test_create_attribute_with_values_categories_and_sync_update(): void
    {
        $fashion = Category::query()->create(['name' => 'Fashion']);

        $this->actingAs($this->admin)
            ->get(route('admin.attributes.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Attributes/Form')
                ->has('options.types')
                ->has('options.categories', 1)
            );

        $this->actingAs($this->admin)->post(route('admin.attributes.store'), [
            'name' => 'Color',
            'type' => AttributeType::Color->value,
            'is_filterable' => true,
            'is_required' => false,
            'is_active' => true,
            'category_ids' => [$fashion->id],
            'values' => [
                ['value' => 'Red', 'color_code' => '#ff0000', 'sort_order' => 1],
                ['value' => 'Blue', 'color_code' => '#0000ff', 'sort_order' => 2],
            ],
        ])->assertRedirect(route('admin.attributes.index'));

        $attribute = Attribute::query()->where('name', 'Color')->with('values')->firstOrFail();
        $this->assertCount(2, $attribute->values);
        $this->assertCount(1, $attribute->categories);

        $red = $attribute->values->firstWhere('value', 'Red');
        $blue = $attribute->values->firstWhere('value', 'Blue');

        // Sync: update Red -> Crimson, drop Blue, add Green
        $this->actingAs($this->admin)->put(route('admin.attributes.update', $attribute), [
            'name' => 'Color',
            'type' => AttributeType::Color->value,
            'category_ids' => [$fashion->id],
            'values' => [
                ['id' => $red->id, 'value' => 'Crimson', 'color_code' => '#dc143c'],
                ['value' => 'Green', 'color_code' => '#00ff00'],
            ],
        ])->assertRedirect();

        $attribute->refresh()->load('values');
        $this->assertCount(2, $attribute->values);
        $this->assertSame('Crimson', $red->fresh()->value);
        $this->assertNull($blue->fresh());
    }

    public function test_removing_attribute_value_used_by_variation_is_blocked(): void
    {
        $attr = Attribute::query()->create([
            'name' => 'Size',
            'type' => AttributeType::Select,
        ]);

        $small = $attr->values()->create(['value' => 'S', 'slug' => 's', 'sort_order' => 1]);
        $medium = $attr->values()->create(['value' => 'M', 'slug' => 'm', 'sort_order' => 2]);

        $productId = DB::table('products')->insertGetId([
            'code' => 'XYZ123456789012',
            'name' => 'T-Shirt',
            'slug' => 't-shirt',
            'type' => 'variable',
            'regular_price' => 20,
            'min_price' => 20,
            'max_price' => 20,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $variationId = DB::table('product_variations')->insertGetId([
            'product_id' => $productId,
            'regular_price' => 20,
            'stock_qty' => 5,
            'stock_status' => 'in_stock',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('product_variation_values')->insert([
            'variation_id' => $variationId,
            'attribute_id' => $attr->id,
            'attribute_value_id' => $small->id,
        ]);

        // Removing 'S' (used by variation) must be blocked while leaving both intact
        $this->actingAs($this->admin)->put(route('admin.attributes.update', $attr), [
            'name' => 'Size',
            'type' => AttributeType::Select->value,
            'values' => [
                ['id' => $medium->id, 'value' => 'M'],
            ],
        ])->assertSessionHasErrors('values');

        $this->assertDatabaseHas('attribute_values', ['id' => $small->id]);

        // Removing 'M' (unused) succeeds
        $this->actingAs($this->admin)->put(route('admin.attributes.update', $attr), [
            'name' => 'Size',
            'type' => AttributeType::Select->value,
            'values' => [
                ['id' => $small->id, 'value' => 'S'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseMissing('attribute_values', ['id' => $medium->id]);
    }
}
