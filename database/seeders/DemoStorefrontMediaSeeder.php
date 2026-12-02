<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\Catalog\CategoryTreeCache;
use App\Services\Storefront\CategoryTreeService;
use Illuminate\Database\Seeder;
use Modules\CMS\Database\Seeders\SliderSeeder;
use Modules\CMS\Models\Page;
use Modules\CMS\Models\PageSection;
use Modules\CMS\Services\HomePageService;
use Modules\MediaManager\Services\DemoMediaImporter;

/**
 * Fills every storefront image slot the demo data leaves empty: hero slides, promo banners,
 * category icons/images and demo shop logos/covers (database/seeders/demo/uploads/storefront).
 *
 * Only empty slots are filled, so anything set in the admin panel is kept. Safe to re-run.
 */
class DemoStorefrontMediaSeeder extends Seeder
{
    /**
     * Top-level category slug => icon file (relative to the demo uploads folder).
     *
     * @var array<string, string>
     */
    protected const CATEGORY_ICONS = [
        'fashion' => 'storefront/categories/fashion.webp',
        'electronic-devices' => 'storefront/categories/electronic-devices.webp',
        'electronic-accessories' => 'storefront/categories/electronic-accessories.webp',
        'home-appliances' => 'storefront/categories/home-appliances.svg',
        'health-beauty' => 'storefront/categories/health-beauty.webp',
        'babies-toys' => 'storefront/categories/babies-toys.webp',
        'sports-outdoor' => 'storefront/categories/sports-outdoor.webp',
        'watches-accessories' => 'storefront/categories/watches-accessories.webp',
        'automotive-motorbike' => 'storefront/categories/automotive-motorbike.webp',
        'digital-product' => 'storefront/categories/digital-product.webp',
        'software' => 'storefront/categories/digital-product.webp',
        'html' => 'storefront/categories/html.webp',
        'wordpress' => 'storefront/categories/wordpress.webp',
        'envato' => 'storefront/categories/envato.webp',
    ];

    /**
     * Demo shop slug => [logo, cover].
     *
     * @var array<string, array{logo: string, cover: string}>
     */
    protected const SHOPS = [
        'gamezone-bd' => ['logo' => 'storefront/shops/gamezone-logo.webp', 'cover' => 'storefront/banners/gadget-town.webp'],
        'style-hub-bd' => ['logo' => 'storefront/shops/style-hub-logo.webp', 'cover' => 'storefront/shops/style-hub-cover.webp'],
    ];

    /**
     * Banner section title => items (image paths are imported, then stored as `image_id`).
     *
     * @var array<string, list<array{title: string, subtitle: string, button: string, link: string, image: string}>>
     */
    protected const BANNERS = [
        'Featured Banners' => [
            ['title' => 'Electrify Your Life', 'subtitle' => 'Electronics', 'button' => 'Shop Now', 'link' => '/search-products?categories=electronic-accessories', 'image' => 'storefront/banners/headphones.webp'],
            ['title' => 'Add Style to Your Feet', 'subtitle' => 'Shoes', 'button' => 'Shop Now', 'link' => '/search-products?categories=fashion', 'image' => 'storefront/banners/sneakers.webp'],
        ],
        'Season Promo' => [
            ['title' => 'Add Style to Your Feet', 'subtitle' => 'New Season', 'button' => 'Shop Now', 'link' => '/search-products?categories=fashion', 'image' => 'storefront/banners/sneakers.webp'],
            ['title' => 'Sound That Moves You', 'subtitle' => 'Accessories', 'button' => 'Shop Now', 'link' => '/search-products?categories=electronic-accessories', 'image' => 'storefront/banners/headphones.webp'],
        ],
        'Editorial Hero' => [
            ['title' => 'Gadget Town', 'subtitle' => 'Best in Electronics', 'button' => 'Shop Now', 'link' => '/search-products?categories=electronic-devices', 'image' => 'storefront/banners/gadget-town.webp'],
        ],
    ];

    public function __construct(protected DemoMediaImporter $media) {}

    public function run(): void
    {
        // Generate thumbnails now instead of waiting for a queue worker.
        config(['queue.default' => 'sync']);

        $this->call(SliderSeeder::class);
        $this->seedBanners();
        $this->seedCategoryImages();
        $this->seedShopImages();

        app(CategoryTreeCache::class)->forget();
        CategoryTreeService::clearCache();
        Page::query()->pluck('id')->each(fn (int $id) => app(HomePageService::class)->forget($id));
    }

    protected function seedBanners(): void
    {
        PageSection::query()
            ->whereIn('component', ['banner', 'cta_banner'])
            ->whereIn('title', array_keys(self::BANNERS))
            ->get()
            ->each(function (PageSection $section): void {
                $settings = $section->settings ?? [];

                if (! empty($settings['items'])) {
                    return;
                }

                $settings['items'] = array_values(array_filter(array_map(function (array $item): ?array {
                    $image = $this->media->import($item['image']);

                    return $image === null ? null : [
                        'title' => $item['title'],
                        'subtitle' => $item['subtitle'],
                        'button' => $item['button'],
                        'link' => $item['link'],
                        'image_id' => $image->id,
                    ];
                }, self::BANNERS[$section->title])));

                $section->forceFill(['settings' => $settings])->save();
            });
    }

    /**
     * Icons for the main categories; photos (from their own products) for sub-categories.
     * A sub-category without products shows its parent's icon.
     */
    protected function seedCategoryImages(): void
    {
        $categories = Category::query()->orderBy('depth')->orderBy('id')->get();

        foreach ($categories as $category) {
            if ($category->icon_id === null && isset(self::CATEGORY_ICONS[$category->slug])) {
                $category->icon_id = $this->media->import(self::CATEGORY_ICONS[$category->slug])?->id;
            }

            if ($category->icon_id === null && $category->parent_id !== null) {
                $category->icon_id = $categories->firstWhere('id', $category->parent_id)?->icon_id;
            }

            if ($category->image_id === null && $category->parent_id !== null) {
                $category->image_id = Product::query()
                    ->published()
                    ->whereNotNull('thumbnail_id')
                    ->whereHas('categories', fn ($q) => $q->where('categories.id', $category->id))
                    ->orderByDesc('is_featured')
                    ->orderBy('id')
                    ->value('thumbnail_id');
            }

            if ($category->isDirty()) {
                $category->save();
            }
        }
    }

    protected function seedShopImages(): void
    {
        foreach (self::SHOPS as $slug => $images) {
            $vendor = Vendor::query()->where('slug', $slug)->first();

            if ($vendor === null) {
                continue;
            }

            $vendor->logo_id ??= $this->media->import($images['logo'], $vendor->id)?->id;
            $vendor->cover_id ??= $this->media->import($images['cover'], $vendor->id)?->id;

            if ($vendor->isDirty()) {
                $vendor->save();
            }
        }
    }
}
