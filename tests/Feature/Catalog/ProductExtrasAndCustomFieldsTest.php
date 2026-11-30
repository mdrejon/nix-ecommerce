<?php

namespace Tests\Feature\Catalog;

use App\Enums\AttributeType;
use App\Enums\CustomFieldEntity;
use App\Enums\CustomFieldType;
use App\Enums\ProductRelationType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\CustomField;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Modules\MediaManager\Models\Media;
use Tests\TestCase;

class ProductExtrasAndCustomFieldsTest extends TestCase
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

    public function test_custom_fields_crud_validates_rules_allow_list(): void
    {
        // Reject unsafe rule tokens
        $this->actingAs($this->admin)->post(route('admin.custom-fields.store'), [
            'entity' => CustomFieldEntity::Product->value,
            'name' => 'Warranty Serial',
            'key' => 'warranty_serial',
            'type' => CustomFieldType::Text->value,
            'rules' => 'required|unique:users,email',
        ])->assertSessionHasErrors('rules');

        // Accept allow-listed rules
        $this->actingAs($this->admin)->post(route('admin.custom-fields.store'), [
            'entity' => CustomFieldEntity::Product->value,
            'name' => 'Author Name',
            'key' => 'author_name',
            'type' => CustomFieldType::Text->value,
            'rules' => 'required|string|max:120',
            'is_active' => true,
        ])->assertRedirect(route('admin.custom-fields.index'));

        $field = CustomField::query()->where('key', 'author_name')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.custom-fields.edit', $field))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/CustomFields/Form')
                ->where('item.data.key', 'author_name')
            );
    }

    public function test_digital_product_files_use_private_local_disk_and_have_no_public_url(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $zipFile = UploadedFile::fake()->create('theme-package.zip', 256, 'application/zip');

        $uploadResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.products.downloads.upload'), ['file' => $zipFile])
            ->assertCreated();

        $privateMediaId = (int) $uploadResponse->json('id');
        $privateMedia = Media::query()->findOrFail($privateMediaId);

        $this->assertSame('local', $privateMedia->disk);
        $this->assertSame('', $privateMedia->url);
        Storage::disk('local')->assertExists($privateMedia->relativePath());
        Storage::disk('public')->assertMissing($privateMedia->relativePath());

        // Public disk media must be rejected as product_downloads attachment
        $publicMedia = Media::query()->create([
            'disk' => 'public',
            'directory' => 'uploads/2026/11',
            'filename' => 'public.pdf',
            'original_name' => 'public.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size' => 500,
        ]);

        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Bad Public Download',
            'type' => ProductType::Simple->value,
            'is_downloadable' => true,
            'regular_price' => 99,
            'manage_stock' => false,
            'status' => ProductStatus::Published->value,
            'downloads' => [
                ['name' => 'Manual', 'media_id' => $publicMedia->id],
            ],
        ])->assertSessionHasErrors('downloads');

        // Valid digital product with private local media succeeds
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'GTA 6 Digital Code',
            'type' => ProductType::Simple->value,
            'is_virtual' => true,
            'is_downloadable' => true,
            'regular_price' => 5999,
            'manage_stock' => false,
            'download_limit' => 5,
            'download_expiry_days' => 365,
            'status' => ProductStatus::Published->value,
            'downloads' => [
                ['name' => 'Game Package', 'media_id' => $privateMediaId, 'download_limit' => 5],
            ],
        ])->assertRedirect();

        $digital = Product::query()->where('name', 'GTA 6 Digital Code')->firstOrFail();
        $this->assertCount(1, $digital->downloads);
        $this->assertSame($privateMediaId, $digital->downloads->first()->media_id);
    }

    public function test_grouped_external_relations_and_duplicate_flow(): void
    {
        $cat = Category::query()->create(['name' => 'Furniture']);
        $media = Media::query()->create([
            'disk' => 'public',
            'directory' => 'uploads/2026/11',
            'filename' => 'sofa.webp',
            'original_name' => 'sofa.png',
            'mime_type' => 'image/webp',
            'extension' => 'webp',
            'size' => 1000,
        ]);

        $attr = Attribute::query()->create(['name' => 'Finish', 'type' => AttributeType::Select]);
        $oak = $attr->values()->create(['value' => 'Oak', 'slug' => 'oak']);

        $field = CustomField::query()->create([
            'entity' => CustomFieldEntity::Product,
            'name' => 'Material Origin',
            'key' => 'origin',
            'type' => CustomFieldType::Text,
            'is_active' => true,
        ]);

        $child = Product::query()->create([
            'code' => 'CHILD0000000001',
            'name' => 'Dining Chair',
            'type' => ProductType::Simple,
            'regular_price' => 4500,
            'min_price' => 4500,
            'max_price' => 4500,
            'status' => ProductStatus::Published,
        ]);

        // External product requires external_url
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Affiliate Gadget',
            'type' => ProductType::External->value,
            'regular_price' => 100,
            'manage_stock' => false,
            'status' => ProductStatus::Published->value,
        ])->assertSessionHasErrors('external_url');

        // Product search AJAX endpoint works
        $this->actingAs($this->admin)
            ->getJson(route('admin.ajax.products', ['search' => 'Chair']))
            ->assertOk()
            ->assertJsonFragment(['id' => $child->id, 'name' => 'Dining Chair']);

        // Create variable/grouped product with relations, gallery, attributes, custom fields & variation
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'name' => 'Furniture Combo',
            'type' => ProductType::Variable->value,
            'sku' => 'FURN-100',
            'thumbnail_id' => $media->id,
            'gallery_ids' => [$media->id],
            'category_ids' => [$cat->id],
            'primary_category_id' => $cat->id,
            'regular_price' => 0,
            'manage_stock' => false,
            'status' => ProductStatus::Published->value,
            'related_product_ids' => [$child->id],
            'upsell_product_ids' => [$child->id],
            'group_items' => [
                ['child_product_id' => $child->id, 'qty' => 4],
            ],
            'custom_fields' => [
                $field->id => 'Bangladesh',
            ],
            'variation_attributes' => [
                ['attribute_id' => $attr->id, 'value_ids' => [$oak->id]],
            ],
            'variations' => [
                ['values' => [$attr->id => $oak->id], 'sku' => 'FURN-OAK', 'regular_price' => 25000, 'stock_qty' => 3],
            ],
        ])->assertRedirect();

        $original = Product::query()->where('sku', 'FURN-100')->firstOrFail();

        // Duplicate endpoint pre-fills draft payload with relations/gallery/variations/categories
        $dupResponse = $this->actingAs($this->admin)
            ->get(route('admin.products.duplicate', $original->code))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Form')
                ->where('mode', 'duplicate')
                ->where('item.data.status', ProductStatus::Draft->value)
                ->where('item.data.sku', 'FURN-100-COPY')
                ->has('item.data.variations', 1)
                ->where('item.data.related_product_ids.0', $child->id)
            );

        // Save the duplicated payload as a brand-new product
        $prefilled = $dupResponse->viewData('page')['props']['item']['data'];
        $prefilled['name'] = 'Furniture Combo Copy';

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $prefilled)
            ->assertRedirect();

        $copy = Product::query()->where('sku', 'FURN-100-COPY')->firstOrFail();

        $this->assertNotSame($original->code, $copy->code);
        $this->assertSame(ProductStatus::Draft, $copy->status);
        $this->assertCount(1, $copy->categories);
        $this->assertCount(1, $copy->variations);
        $this->assertSame([$media->id], $copy->mediaIn('gallery')->pluck('media.id')->all());
        $this->assertSame(1, Media::query()->count());
        $this->assertSame(
            [$child->id],
            $copy->relations()->where('type', ProductRelationType::Related)->pluck('related_product_id')->all(),
        );
        $this->assertSame('Bangladesh', $copy->customFieldValues()->first()?->value);
        $this->assertSame(1, DB::table('product_group_items')->where('parent_product_id', $copy->id)->count());
    }
}
