<?php

namespace Modules\CMS\Database\Seeders;

use App\Enums\PageType;
use Illuminate\Database\Seeder;
use Modules\CMS\Models\Page;
use Modules\CMS\Models\PageSection;
use Modules\CMS\Services\HomePageService;

/**
 * Seeds informational CMS pages and the 10 home layouts (modelled on the retired static design: index.html, page/home-2..9.html).
 */
class CmsPageSeeder extends Seeder
{
    /**
     * Ordered section layouts mirroring the static templates.
     *
     * @var array<string, array{title: string, default: bool, sections: list<array{component: string, title: string, settings: array<string, mixed>}>}>
     */
    private const HOME_LAYOUTS = [
        'home' => [
            'title' => 'Default Home',
            'default' => true,
            'sections' => [
                ['component' => 'slider', 'title' => 'Hero Slider', 'settings' => ['slider_slug' => 'home-page']],
                ['component' => 'services_strip', 'title' => 'Services Strip', 'settings' => ['items' => [['title' => 'Free Shipping', 'text' => 'On orders over 1000'], ['title' => '24/7 Support', 'text' => 'Dedicated helpdesk']]]],
                ['component' => 'category_grid', 'title' => 'Popular Categories', 'settings' => ['columns' => 6, 'limit' => 12]],
                ['component' => 'flash_sale', 'title' => 'Flash Sale', 'settings' => ['limit' => 10]],
                ['component' => 'product_carousel', 'title' => 'New Arrivals', 'settings' => ['source' => 'latest', 'limit' => 12]],
                ['component' => 'banner', 'title' => 'Featured Banners', 'settings' => ['columns' => 2, 'items' => []]],
                ['component' => 'product_tabs_grid', 'title' => 'Trending Collections', 'settings' => ['columns' => 5, 'tabs' => [['label' => 'Featured', 'source' => 'featured', 'limit' => 10], ['label' => 'Best Selling', 'source' => 'best_selling', 'limit' => 10]]]],
                ['component' => 'brand_slider', 'title' => 'Top Brands', 'settings' => ['limit' => 12]],
                ['component' => 'vendor_list', 'title' => 'Top Vendors', 'settings' => ['limit' => 8]],
                ['component' => 'newsletter', 'title' => 'Newsletter', 'settings' => ['text' => 'Get updates on new offers', 'button' => 'Subscribe']],
            ],
        ],
        'home-2' => [
            'title' => 'Home Layout 2 (Fashion)',
            'default' => false,
            'sections' => [
                ['component' => 'slider', 'title' => 'Fashion Slider', 'settings' => ['slider_slug' => 'fashion']],
                ['component' => 'category_grid', 'title' => 'Shop by Category', 'settings' => ['columns' => 6, 'limit' => 6]],
                ['component' => 'product_carousel', 'title' => 'Featured Wear', 'settings' => ['source' => 'featured', 'limit' => 10]],
                ['component' => 'banner', 'title' => 'Season Promo', 'settings' => ['columns' => 2, 'items' => []]],
                ['component' => 'brand_slider', 'title' => 'Fashion Brands', 'settings' => ['limit' => 10]],
            ],
        ],
        'home-3' => [
            'title' => 'Home Layout 3 (Electronics)',
            'default' => false,
            'sections' => [
                ['component' => 'slider', 'title' => 'Tech Showcase', 'settings' => ['slider_slug' => 'home-page']],
                ['component' => 'flash_sale', 'title' => 'Tech Deals', 'settings' => ['limit' => 8]],
                ['component' => 'product_tabs_grid', 'title' => 'Gadgets & Gear', 'settings' => ['columns' => 4, 'tabs' => [['label' => 'Latest', 'source' => 'latest', 'limit' => 8]]]],
                ['component' => 'services_strip', 'title' => 'Guarantees', 'settings' => ['items' => []]],
            ],
        ],
        'home-4' => [
            'title' => 'Home Layout 4 (Grocery)',
            'default' => false,
            'sections' => [
                ['component' => 'slider', 'title' => 'Fresh Deals', 'settings' => ['slider_slug' => 'grocery']],
                ['component' => 'category_grid', 'title' => 'Aisles', 'settings' => ['columns' => 6, 'limit' => 12]],
                ['component' => 'product_carousel', 'title' => 'Daily Essentials', 'settings' => ['source' => 'latest', 'limit' => 12]],
            ],
        ],
        'home-5' => [
            'title' => 'Home Layout 5 (Accessories)',
            'default' => false,
            'sections' => [
                ['component' => 'slider', 'title' => 'Accessories Showcase', 'settings' => ['slider_slug' => 'fashion-accessories']],
                ['component' => 'product_carousel', 'title' => 'Trending Accessories', 'settings' => ['source' => 'featured', 'limit' => 12]],
                ['component' => 'newsletter', 'title' => 'Newsletter', 'settings' => ['text' => 'Join our list', 'button' => 'Join']],
            ],
        ],
        'home-6' => [
            'title' => 'Home Layout 6 (Marketplace)',
            'default' => false,
            'sections' => [
                ['component' => 'slider', 'title' => 'Marketplace Banner', 'settings' => ['slider_slug' => 'home-page']],
                ['component' => 'vendor_list', 'title' => 'Verified Stores', 'settings' => ['limit' => 12]],
                ['component' => 'product_carousel', 'title' => 'Best Sellers', 'settings' => ['source' => 'best_selling', 'limit' => 12]],
            ],
        ],
        'home-7' => [
            'title' => 'Home Layout 7 (Minimalist)',
            'default' => false,
            'sections' => [
                ['component' => 'category_grid', 'title' => 'Collections', 'settings' => ['columns' => 4, 'limit' => 8]],
                ['component' => 'product_carousel', 'title' => 'New Releases', 'settings' => ['source' => 'latest', 'limit' => 8]],
            ],
        ],
        'home-8' => [
            'title' => 'Home Layout 8 (Flash Focus)',
            'default' => false,
            'sections' => [
                ['component' => 'flash_sale', 'title' => 'Mega Flash Deals', 'settings' => ['limit' => 12]],
                ['component' => 'product_tabs_grid', 'title' => 'More Products', 'settings' => ['columns' => 5, 'tabs' => [['label' => 'On Sale', 'source' => 'on_sale', 'limit' => 10]]]],
            ],
        ],
        'home-9' => [
            'title' => 'Home Layout 9 (Editorial)',
            'default' => false,
            'sections' => [
                ['component' => 'banner', 'title' => 'Editorial Hero', 'settings' => ['columns' => 1, 'items' => []]],
                ['component' => 'product_carousel', 'title' => 'Editors Picks', 'settings' => ['source' => 'featured', 'limit' => 10]],
                ['component' => 'brand_slider', 'title' => 'Featured Labels', 'settings' => ['limit' => 10]],
            ],
        ],
        'home-10' => [
            'title' => 'Home Layout 10 (Digital Store)',
            'default' => false,
            'sections' => [
                ['component' => 'slider', 'title' => 'Digital Assets', 'settings' => ['slider_slug' => 'home-page']],
                ['component' => 'product_carousel', 'title' => 'Digital Downloads', 'settings' => ['source' => 'latest', 'limit' => 12]],
                ['component' => 'newsletter', 'title' => 'Subscribe', 'settings' => ['text' => 'Weekly freebies', 'button' => 'Subscribe']],
            ],
        ],
    ];

    public function run(): void
    {
        $infoPages = [
            ['title' => 'About Us', 'slug' => 'about-us', 'content' => '<p>Welcome to NIX eCommerce marketplace.</p>'],
            ['title' => 'Contact Us', 'slug' => 'contact-us', 'content' => '<p>Reach out to our customer support team.</p>'],
            ['title' => 'Privacy Policy', 'slug' => 'privacy-policy', 'content' => '<p>Your privacy is important to us.</p>'],
            ['title' => 'Refund Policy', 'slug' => 'refund-policy', 'content' => '<p>7-day hassle-free return and refund policy.</p>'],
            ['title' => 'Digital Payments', 'slug' => 'digital-payments', 'content' => '<p>Supported online payment gateways.</p>'],
        ];

        foreach ($infoPages as $row) {
            Page::query()->updateOrCreate(
                ['vendor_id' => null, 'slug' => $row['slug']],
                [
                    'type' => PageType::Page,
                    'title' => $row['title'],
                    'content' => $row['content'],
                    'is_active' => true,
                    'is_default_home' => false,
                ],
            );
        }

        foreach (self::HOME_LAYOUTS as $slug => $config) {
            $page = Page::query()->updateOrCreate(
                ['vendor_id' => null, 'slug' => $slug],
                [
                    'type' => PageType::Home,
                    'title' => $config['title'],
                    'is_active' => true,
                    'is_default_home' => $config['default'],
                ],
            );

            if ($page->sections()->count() === 0) {
                foreach ($config['sections'] as $index => $sec) {
                    PageSection::query()->create([
                        'page_id' => $page->id,
                        'component' => $sec['component'],
                        'title' => $sec['title'],
                        'settings' => $sec['settings'],
                        'sort_order' => $index,
                        'is_active' => true,
                    ]);
                }
            }

            app(HomePageService::class)->forget($page);
        }
    }
}
