<?php

namespace Tests\Feature\Catalog;

use App\Enums\AttributeType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Attribute;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariationTest extends TestCase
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

    public function test_generate_and_save_2x3_variation_matrix_and_reject_duplicates(): void
    {
        $color = Attribute::query()->create(['name' => 'Color', 'type' => AttributeType::Color]);
        $red = $color->values()->create(['value' => 'Red', 'slug' => 'red', 'color_code' => '#ff0000']);
        $blue = $color->values()->create(['value' => 'Blue', 'slug' => 'blue', 'color_code' => '#0000ff']);

        $size = Attribute::query()->create(['name' => 'Size', 'type' => AttributeType::Select]);
        $s = $size->values()->create(['value' => 'S', 'slug' => 's']);
        $m = $size->values()->create(['value' => 'M', 'slug' => 'm']);
        $l = $size->values()->create(['value' => 'L', 'slug' => 'l']);

        $variationAttributes = [
            ['attribute_id' => $color->id, 'value_ids' => [$red->id, $blue->id]],
            ['attribute_id' => $size->id, 'value_ids' => [$s->id, $m->id, $l->id]],
        ];

        $generateResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.ajax.products.variations.generate'), [
                'variation_attributes' => $variationAttributes,
            ])
            ->assertOk()
            ->assertJsonCount(6, 'combinations');

        $combinations = $generateResponse->json('combinations');

        // Reject duplicate combinations on store
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Duplicate Combo Hoodie',
            'type' => ProductType::Variable->value,
            'regular_price' => 0,
            'manage_stock' => false,
            'status' => ProductStatus::Published->value,
            'variation_attributes' => $variationAttributes,
            'variations' => [
                ['values' => $combinations[0]['values'], 'regular_price' => 500, 'stock_qty' => 5],
                ['values' => $combinations[0]['values'], 'regular_price' => 600, 'stock_qty' => 5],
            ],
        ])->assertSessionHasErrors('variations.1.values');

        // Build full 2x3 matrix with distinct prices
        $variationsPayload = [];
        foreach ($combinations as $idx => $combo) {
            $variationsPayload[] = [
                'values' => $combo['values'],
                'sku' => 'HOODIE-'.($idx + 1),
                'regular_price' => 500 + ($idx * 100),
                'sale_price' => $idx === 0 ? 450 : null,
                'stock_qty' => 10,
                'stock_status' => StockStatus::InStock->value,
                'is_active' => true,
            ];
        }

        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Matrix Hoodie',
            'type' => ProductType::Variable->value,
            'regular_price' => 0,
            'manage_stock' => false,
            'status' => ProductStatus::Published->value,
            'variation_attributes' => $variationAttributes,
            'variations' => $variationsPayload,
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Matrix Hoodie')->firstOrFail();

        $this->assertCount(6, $product->variations);
        $this->assertEquals(450.00, (float) $product->min_price);
        $this->assertEquals(1000.00, (float) $product->max_price);
        $this->assertSame(60, $product->stock_qty);
        $this->assertSame(StockStatus::InStock, $product->stock_status);

        $matrix = $product->variationMatrix();
        $this->assertCount(2, $matrix['attributes']);
        $this->assertCount(6, $matrix['variations']);
    }
}
