<?php

namespace Tests\Feature\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Modules\MediaManager\Models\Media;
use Tests\TestCase;

class ProductCoreTest extends TestCase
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

    public function test_admin_can_create_and_edit_simple_product_with_relations_and_seo(): void
    {
        $cat1 = Category::query()->create(['name' => 'Men Fashion']);
        $cat2 = Category::query()->create(['name' => 'Shirts']);
        $brand = Brand::query()->create(['name' => 'NIX Studio']);
        $unit = Unit::query()->create(['name' => 'Piece', 'abbr' => 'pc']);
        $media = Media::query()->create([
            'disk' => 'public',
            'directory' => 'uploads/2026/11',
            'filename' => 'shirt.webp',
            'original_name' => 'shirt.png',
            'mime_type' => 'image/webp',
            'extension' => 'webp',
            'size' => 1024,
        ]);

        $attr = Attribute::query()->create(['name' => 'Material']);
        $cotton = $attr->values()->create(['value' => 'Cotton', 'slug' => 'cotton']);

        $this->actingAs($this->admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Form')
                ->where('mode', 'create')
            );

        // Conditional validation: sale_price >= regular_price fails
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Invalid Sale',
            'type' => ProductType::Simple->value,
            'regular_price' => 100,
            'sale_price' => 120,
            'manage_stock' => true,
            'stock_qty' => 5,
            'status' => ProductStatus::Draft->value,
        ])->assertSessionHasErrors('sale_price');

        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Premium Cotton Shirt',
            'type' => ProductType::Simple->value,
            'sku' => 'SHIRT-001',
            'brand_id' => $brand->id,
            'unit_id' => $unit->id,
            'thumbnail_id' => $media->id,
            'gallery_ids' => [$media->id],
            'regular_price' => 1500,
            'sale_price' => 1200,
            'manage_stock' => true,
            'stock_qty' => 20,
            'category_ids' => [$cat1->id, $cat2->id],
            'primary_category_id' => $cat2->id,
            'tags' => ['Summer', 'Casual'],
            'attributes' => [
                ['attribute_id' => $attr->id, 'value_ids' => [$cotton->id], 'is_visible' => true],
                ['attribute_id' => null, 'custom_name' => 'Care', 'custom_values' => ['Cold Wash'], 'is_visible' => true],
            ],
            'meta_title' => 'Cotton Shirt SEO',
            'meta_description' => 'Best cotton shirt',
            'status' => ProductStatus::Published->value,
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'SHIRT-001')->firstOrFail();

        $this->assertSame(15, strlen($product->code));
        $this->assertTrue($product->is_on_sale);
        $this->assertSame(1200.0, $product->effective_price);
        $this->assertSame(20, $product->discount_percent);
        $this->assertEquals(1200.00, (float) $product->min_price);
        $this->assertEquals(1500.00, (float) $product->max_price);
        $this->assertNotNull($product->published_at);

        $this->assertCount(2, $product->categories);
        $this->assertSame(1, DB::table('category_product')->where('product_id', $product->id)->where('is_primary', true)->count());
        $this->assertSame($cat2->id, DB::table('category_product')->where('product_id', $product->id)->where('is_primary', true)->value('category_id'));
        $this->assertCount(1, $product->mediaIn('gallery')->get());
        $this->assertCount(2, $product->tags);
        $this->assertCount(2, $product->productAttributes);
        $this->assertCount(1, $product->attributeValues);

        // Edit page & update
        $this->actingAs($this->admin)
            ->get(route('admin.products.edit', $product->code))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Form')
                ->where('mode', 'edit')
                ->where('item.data.code', $product->code)
                ->where('item.data.primary_category_id', $cat2->id)
            );
    }

    public function test_admin_products_list_filters_and_bulk_actions(): void
    {
        $cat = Category::query()->create(['name' => 'Gadgets']);
        $brand = Brand::query()->create(['name' => 'Sony']);

        $p1 = Product::query()->create([
            'code' => 'CODE00000000001',
            'name' => 'Alpha Camera',
            'type' => ProductType::Simple,
            'sku' => 'ALPHA-1',
            'brand_id' => $brand->id,
            'regular_price' => 500,
            'min_price' => 500,
            'max_price' => 500,
            'status' => ProductStatus::Draft,
        ]);
        $p1->categories()->attach($cat->id, ['is_primary' => true]);

        $p2 = Product::query()->create([
            'code' => 'CODE00000000002',
            'name' => 'Beta Speaker',
            'type' => ProductType::Simple,
            'sku' => 'BETA-1',
            'regular_price' => 200,
            'min_price' => 200,
            'max_price' => 200,
            'status' => ProductStatus::Draft,
        ]);

        // Filter by category and search
        $this->actingAs($this->admin)
            ->get(route('admin.products.index', ['search' => 'Alpha', 'filter' => ['category' => $cat->id, 'brand' => $brand->id]]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Index')
                ->has('items.data', 1)
                ->where('items.data.0.code', 'CODE00000000001')
            );

        // Bulk publish
        $this->actingAs($this->admin)
            ->post(route('admin.products.bulk'), [
                'action' => 'publish',
                'ids' => [$p1->id, $p2->id],
            ])
            ->assertRedirect();

        $this->assertSame(ProductStatus::Published, $p1->fresh()->status);
        $this->assertSame(ProductStatus::Published, $p2->fresh()->status);

        // Bulk delete
        $this->actingAs($this->admin)
            ->post(route('admin.products.bulk'), [
                'action' => 'delete',
                'ids' => [$p2->id],
            ])
            ->assertRedirect();

        $this->assertSoftDeleted('products', ['id' => $p2->id]);
    }
}
