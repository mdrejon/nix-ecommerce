<?php

namespace Tests\Feature\Storefront;

use App\Enums\AttributeType;
use App\Enums\BrandStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Modules\CMS\Database\Seeders\CmsPageSeeder;
use Tests\TestCase;

class StorefrontCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Vendor $activeVendor;

    protected Vendor $suspendedVendor;

    protected Category $parentCategory;

    protected Category $childCategory;

    protected Brand $appleBrand;

    protected Brand $samsungBrand;

    protected AttributeValue $colorBlack;

    protected Product $phoneProduct;

    protected Product $budgetProduct;

    protected Product $draftProduct;

    protected Product $suspendedVendorProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            CmsPageSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->activeVendor = Vendor::query()->create([
            'name' => 'Tech Hub',
            'slug' => 'tech-hub',
            'email' => 'techhub@example.com',
            'status' => VendorStatus::Active,
        ]);

        $this->suspendedVendor = Vendor::query()->create([
            'name' => 'Blocked Store',
            'slug' => 'blocked-store',
            'email' => 'blocked@example.com',
            'status' => VendorStatus::Suspended,
        ]);

        $this->parentCategory = Category::query()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
            'show_in_menu' => true,
        ]);

        $this->childCategory = Category::query()->create([
            'parent_id' => $this->parentCategory->id,
            'name' => 'Smartphones',
            'slug' => 'smartphones',
            'is_active' => true,
            'show_in_menu' => true,
        ]);

        $this->appleBrand = Brand::query()->create([
            'name' => 'Apple',
            'slug' => 'apple',
            'status' => BrandStatus::Active,
        ]);

        $this->samsungBrand = Brand::query()->create([
            'name' => 'Samsung',
            'slug' => 'samsung',
            'status' => BrandStatus::Active,
        ]);

        $colorAttr = Attribute::query()->create([
            'name' => 'Color',
            'slug' => 'color',
            'type' => AttributeType::Color,
            'is_filterable' => true,
            'is_active' => true,
        ]);

        $this->colorBlack = AttributeValue::query()->create([
            'attribute_id' => $colorAttr->id,
            'value' => 'Black',
            'slug' => 'black',
            'color_code' => '#000000',
        ]);

        $this->phoneProduct = Product::query()->create([
            'vendor_id' => $this->activeVendor->id,
            'code' => 'PHONE0000000001',
            'name' => 'iPhone 16 Pro',
            'slug' => 'iphone-16-pro',
            'type' => ProductType::Simple,
            'sku' => 'IP16-PRO',
            'brand_id' => $this->appleBrand->id,
            'regular_price' => 1200,
            'sale_price' => 999,
            'min_price' => 999,
            'max_price' => 999,
            'manage_stock' => true,
            'stock_qty' => 25,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'rating_avg' => 4.8,
            'rating_count' => 12,
            'total_sales' => 50,
            'is_featured' => true,
        ]);
        $this->phoneProduct->categories()->attach($this->childCategory->id, ['is_primary' => true]);
        ProductAttribute::query()->create([
            'product_id' => $this->phoneProduct->id,
            'attribute_id' => $colorAttr->id,
            'is_visible' => true,
        ]);
        $this->phoneProduct->attributeValues()->attach($this->colorBlack->id, ['attribute_id' => $colorAttr->id]);

        $this->budgetProduct = Product::query()->create([
            'vendor_id' => $this->activeVendor->id,
            'code' => 'PHONE0000000002',
            'name' => 'Galaxy A15',
            'slug' => 'galaxy-a15',
            'type' => ProductType::Simple,
            'sku' => 'GAL-A15',
            'brand_id' => $this->samsungBrand->id,
            'regular_price' => 200,
            'min_price' => 200,
            'max_price' => 200,
            'manage_stock' => true,
            'stock_qty' => 40,
            'stock_status' => StockStatus::InStock,
            'status' => ProductStatus::Published,
            'rating_avg' => 3.5,
            'rating_count' => 4,
            'total_sales' => 10,
        ]);
        $this->budgetProduct->categories()->attach($this->childCategory->id, ['is_primary' => true]);

        $this->draftProduct = Product::query()->create([
            'vendor_id' => $this->activeVendor->id,
            'code' => 'DRAFT0000000001',
            'name' => 'Unreleased Draft Phone',
            'slug' => 'unreleased-draft-phone',
            'type' => ProductType::Simple,
            'sku' => 'DRAFT-1',
            'regular_price' => 500,
            'min_price' => 500,
            'max_price' => 500,
            'status' => ProductStatus::Draft,
        ]);

        $this->suspendedVendorProduct = Product::query()->create([
            'vendor_id' => $this->suspendedVendor->id,
            'code' => 'SUSP00000000001',
            'name' => 'Suspended Vendor Gadget',
            'slug' => 'suspended-vendor-gadget',
            'type' => ProductType::Simple,
            'sku' => 'SUSP-1',
            'regular_price' => 300,
            'min_price' => 300,
            'max_price' => 300,
            'status' => ProductStatus::Published,
        ]);
    }

    public function test_home_cms_pages_and_categories_tree_render(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Home')
                ->has('sections')
                ->has('seo.title')
            );

        $this->get(route('pages.show', 'about-us'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Page')
                ->where('page.slug', 'about-us')
            );

        $this->get(route('categories.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Categories')
                ->has('categories', 1)
                ->where('categories.0.slug', 'electronics')
                ->where('categories.0.products_count', 2)
                ->where('categories.0.children.0.slug', 'smartphones')
            );
    }

    public function test_search_filter_combinations_sorting_and_legacy_redirects_exclude_hidden_products(): void
    {
        // Legacy path redirect
        $this->get('/search-products/categories=electronics')
            ->assertRedirect('/search-products?categories=electronics');

        // Parent category subtree filter matches child category products and excludes draft/suspended vendor
        $this->get(route('search.products', ['categories' => 'electronics']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Search')
                ->has('products.data', 2)
                ->has('facets.categories')
                ->has('facets.brands')
                ->has('facets.attributes')
                ->has('facets.ratings', 5)
            );

        // Individual brand, attribute, price, rating filters
        $this->get(route('search.products', ['brands' => 'apple']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 1));

        $this->get(route('search.products', ['attributes' => ['color' => 'black']]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 1));

        $this->get(route('search.products', ['price_range' => '800-1100']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 1));

        $this->get(route('search.products', ['rating' => 4]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 1));

        // Combined brand + attribute + price_range + rating + sort_by
        $this->get(route('search.products', [
            'categories' => 'electronics',
            'brands' => 'apple',
            'attributes' => ['color' => 'black'],
            'price_range' => '800-1100',
            'rating' => 4,
            'sort_by' => 'price_asc',
        ]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.slug', 'iphone-16-pro')
                ->where('products.data.0.effective_price', 999)
                ->where('products.data.0.vendor.slug', 'tech-hub')
            );

        // Price descending sorting order
        $this->get(route('search.products', ['sort_by' => 'price_desc']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('products.data.0.slug', 'iphone-16-pro')
                ->where('products.data.1.slug', 'galaxy-a15')
            );

        // Keyword search never exposes suspended vendor or draft products
        $this->get(route('search.products', ['keyword' => 'Suspended']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('products.data', 0));
    }

    public function test_product_detail_preview_permissions_throttled_views_quick_view_compare_and_shop(): void
    {
        // Published product renders full details + JSON-LD + throttled view count
        $this->get(route('products.show', $this->phoneProduct->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Product/Show')
                ->where('product.slug', 'iphone-16-pro')
                ->where('seo.json_ld.@type', 'Product')
                ->has('breadcrumbs', 4)
                // Recommendations are deferred; without hand-picked ones the same-category products are used.
                ->missing('related')
                ->loadDeferredProps('recommendations', fn (AssertableInertia $reload) => $reload
                    ->where('related.0.slug', $this->budgetProduct->slug)
                    ->has('upsells', 0)
                )
            );

        // Reload in same session should not increment views a second time
        $this->get(route('products.show', $this->phoneProduct->slug))->assertOk();
        $this->assertSame(1, $this->phoneProduct->fresh()->views);

        // Draft and suspended vendor products return 404 to guests
        $this->get(route('products.show', $this->draftProduct->slug))->assertNotFound();
        $this->get(route('products.show', $this->suspendedVendorProduct->slug))->assertNotFound();

        // Admin can preview draft product with ?preview=1
        $this->actingAs($this->admin)
            ->get(route('products.show', ['slug' => $this->draftProduct->slug, 'preview' => 1]))
            ->assertOk();

        // Quick view & compare endpoints
        $this->getJson(route('ajax.products.quick-view', $this->phoneProduct->slug))
            ->assertOk()
            ->assertJsonPath('product.slug', 'iphone-16-pro');

        $this->getJson(route('ajax.compare', [
            'ids' => [$this->phoneProduct->id, $this->budgetProduct->id, $this->draftProduct->id],
        ]))
            ->assertOk()
            ->assertJsonCount(2, 'products');

        // Active vendor shop & legacy profile redirect; suspended vendor returns 404
        $this->get(route('shop.show', $this->activeVendor->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Shop/Show')
                ->where('vendor.slug', 'tech-hub')
                ->has('products.data', 2)
            );

        $this->get(route('shop.profile.legacy', $this->activeVendor->slug))
            ->assertRedirect(route('shop.profile', $this->activeVendor->slug));

        $this->get(route('shop.profile', $this->activeVendor->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Storefront/Shop/Profile')
                ->where('vendor.slug', 'tech-hub')
            );

        $this->get(route('shop.show', $this->suspendedVendor->slug))->assertNotFound();
    }
}
