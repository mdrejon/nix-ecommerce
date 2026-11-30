<?php

namespace Tests\Feature\Modules\CMS;

use App\Enums\PageType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Modules\CMS\Database\Seeders\CmsPageSeeder;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;
use Tests\TestCase;

class CmsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            CmsPageSeeder::class,
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    public function test_cms_page_sanitizes_html_and_seeder_creates_10_home_layouts(): void
    {
        $this->assertSame(10, Page::query()->whereNull('vendor_id')->where('type', PageType::Home)->count());

        $defaultHome = Page::query()->where('slug', 'home')->firstOrFail();
        $this->assertTrue($defaultHome->is_default_home);
        $this->assertSame(
            ['slider', 'services_strip', 'category_grid', 'flash_sale', 'product_carousel'],
            $defaultHome->sections()->orderBy('sort_order')->limit(5)->pluck('component')->all(),
        );

        // XSS script stripped by Symfony HtmlSanitizer
        $this->actingAs($this->admin)->post(route('admin.cms.pages.store'), [
            'title' => 'Safe Info Page',
            'content' => '<p>Hello World</p><script>alert(1)</script><img src="/img.png" onerror="alert(2)">',
            'is_active' => true,
        ])->assertRedirect();

        $page = Page::query()->where('title', 'Safe Info Page')->firstOrFail();
        $this->assertStringContainsString('<p>Hello World</p>', $page->content);
        $this->assertStringNotContainsString('<script', $page->content);
        $this->assertStringNotContainsString('onerror', $page->content);
    }

    public function test_home_builder_save_reorder_and_resolver_data(): void
    {
        $cat = Category::query()->create(['name' => 'Watches', 'is_active' => true]);
        $brand = Brand::query()->create(['name' => 'Casio']);
        $vendor = Vendor::query()->create(['name' => 'Time Store', 'status' => VendorStatus::Active]);

        $product = Product::query()->create([
            'vendor_id' => $vendor->id,
            'code' => 'CMS000000000001',
            'name' => 'Classic Watch',
            'type' => ProductType::Simple,
            'regular_price' => 3000,
            'sale_price' => 2400,
            'min_price' => 2400,
            'max_price' => 3000,
            'status' => ProductStatus::Published,
            'is_featured' => true,
        ]);

        $home = Page::query()->where('slug', 'home-2')->firstOrFail();

        $this->actingAs($this->admin)
            ->get(route('admin.cms.builder.show', $home->slug))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('CMS::Admin/HomePages/Builder')
                ->has('components')
            );

        $this->actingAs($this->admin)->put(route('admin.cms.builder.update', $home->slug), [
            'sections' => [
                ['component' => 'category_grid', 'title' => 'Categories', 'settings' => ['category_ids' => [$cat->id]], 'sort_order' => 0, 'is_active' => true],
                ['component' => 'product_carousel', 'title' => 'Latest', 'settings' => ['source' => 'latest', 'limit' => 5], 'sort_order' => 1, 'is_active' => true],
                ['component' => 'brand_slider', 'title' => 'Brands', 'settings' => ['limit' => 5], 'sort_order' => 2, 'is_active' => true],
                ['component' => 'vendor_list', 'title' => 'Vendors', 'settings' => ['limit' => 5], 'sort_order' => 3, 'is_active' => true],
                ['component' => 'html', 'title' => 'Promo HTML', 'settings' => ['html' => '<p>Sale!</p><script>bad()</script>'], 'sort_order' => 4, 'is_active' => true],
            ],
        ])->assertRedirect();

        /** @var HomePageService $resolver */
        $resolver = app(HomePageService::class);
        $resolved = $resolver->resolve($home->fresh());

        $this->assertCount(5, $resolved);
        $this->assertSame('Watches', $resolved[0]['data']['categories'][0]['name']);
        $this->assertSame($product->id, $resolved[1]['data']['products'][0]['id']);
        $this->assertSame($brand->id, $resolved[2]['data']['brands'][0]['id']);
        $this->assertSame($vendor->id, $resolved[3]['data']['vendors'][0]['id']);
        $this->assertStringNotContainsString('<script', $resolved[4]['data']['html']);
    }

    public function test_theme_options_and_vendor_decoration_restrictions(): void
    {
        $this->actingAs($this->admin)->put(route('admin.cms.theme.update'), [
            'primary_color' => '#ff6600',
            'header_bg' => '#111111',
            'font_family' => 'Inter',
        ])->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('settings.theme.primary_color', '#ff6600')
            );

        $vendorUser = User::factory()->create();
        $vendorUser->assignRole('vendor');
        $vendor = Vendor::query()->create(['name' => 'Decor Shop', 'status' => VendorStatus::Active]);
        $vendor->users()->attach($vendorUser->id, ['role' => VendorMemberRole::Owner->value]);

        $this->actingAs($vendorUser)->post(route('vendor.homes.store'), [
            'title' => 'My Shop Front',
            'slug' => 'my-shop-front',
            'is_default_home' => true,
        ])->assertRedirect();

        // Restricted component like brand_slider is rejected for vendor builder
        $this->actingAs($vendorUser)->put(route('vendor.homes.builder.update', 'my-shop-front'), [
            'sections' => [
                ['component' => 'brand_slider', 'title' => 'Not allowed', 'sort_order' => 0, 'is_active' => true],
            ],
        ])->assertSessionHasErrors('sections.0.component');

        // Allowed vendor component succeeds
        $this->actingAs($vendorUser)->put(route('vendor.homes.builder.update', 'my-shop-front'), [
            'sections' => [
                ['component' => 'product_carousel', 'title' => 'Shop Picks', 'settings' => ['source' => 'latest'], 'sort_order' => 0, 'is_active' => true],
            ],
        ])->assertRedirect();
    }
}
