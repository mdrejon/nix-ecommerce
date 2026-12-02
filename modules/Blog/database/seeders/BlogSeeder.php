<?php

namespace Modules\Blog\Database\Seeders;

use App\Enums\PostStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Blog\Models\BlogCategory;
use Modules\Blog\Models\BlogPost;

class BlogSeeder extends Seeder
{
    /**
     * Demo articles (slug => title) taken from the retired static design (`frontend/blog/details/*.html`).
     *
     * @var array<string, string>
     */
    protected const DEMO_POSTS = [
        '10-tips-to-maintain-a-healthy-balanced-diet' => '10 Tips to Maintain a Healthy & Balanced Diet',
        '3-self-defense-tips-that-make-you-a-stronger-woman' => '3 Self-Defense Tips That Make You A Stronger Woman',
        '5-best-body-scrubs-in-bangladesh-to-brighten-your-skine9lq' => '5 Best Body Scrubs in Bangladesh to Brighten Your Skin',
        '8-natural-skin-care-tips-how-to-take-care-of-skin-with-natural-in-91ee06c8' => '8 Natural Skin Care Tips: How to Take Care of Skin with Natural Ingredients',
        'a-bold-but-classic-loft-living-room' => 'A Bold But Classic Loft Living Room',
        'best-coffee-for-weight-loss-in-bangladesh' => 'Best Coffee for Weight Loss in Bangladesh',
        'best-sunscreens-for-oily-acne-prone-skin-in-bdk5g4' => 'Best Sunscreens for Oily & Acne Prone Skin in BD',
        'cras-ultricies-ligula-sed-magna-dictum-porta' => 'Cras ultricies ligula sed magna dictum porta.',
        'donec-sollicitudin-molestie-malesuada-donec-sollicitudin-molestie-malesuada' => 'Donec sollicitudin molestie malesuada. Donec sollicitudin molestie malesuada.',
        'easy-home-decorating-tips-for-eid' => 'Easy Home Decorating Tips For Eid!',
        'how-to-choose-the-best-womens-watchb4wg' => 'How to Choose the Best Women’s Watch?',
        'nulla-porttitor-accumsan-tincidunt-donec-rutrum-congue-leo-eget-malesuada' => 'Nulla porttitor accumsan tincidunt. Donec rutrum congue leo eget malesuada.',
        'pared-down-european-style-in-a-living-dining-space' => 'Pared Down European Style in a Living & Dining Space',
        'this-soho-apartment-filled-with-antiques-feels-incredibly-fresh' => 'This Soho Apartment Filled with Antiques Feels Incredibly Fresh',
    ];

    public function run(): void
    {
        $categories = [
            ['name' => 'Health & Wellness', 'slug' => 'health-wellness', 'sort_order' => 10],
            ['name' => 'Beauty & Skincare', 'slug' => 'beauty-skincare', 'sort_order' => 20],
            ['name' => 'Home & Living', 'slug' => 'home-living', 'sort_order' => 30],
            ['name' => 'Fashion & Accessories', 'slug' => 'fashion-accessories', 'sort_order' => 40],
        ];

        $categoryModels = [];
        foreach ($categories as $cat) {
            $categoryModels[$cat['slug']] = BlogCategory::query()->firstOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'is_active' => true,
                    'sort_order' => $cat['sort_order'],
                ],
            );
        }

        $categorySlugs = array_keys($categoryModels);
        $index = 0;

        foreach (self::DEMO_POSTS as $slug => $title) {
            $catSlug = $categorySlugs[$index % count($categorySlugs)];

            BlogPost::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'blog_category_id' => $categoryModels[$catSlug]->id,
                    'title' => $title,
                    'summary' => Str::limit("Insights and practical guidance on {$title}.", 180),
                    'content' => "<p>{$title} — practical tips curated from our editorial guide.</p>",
                    'status' => PostStatus::Published,
                    'published_at' => now()->subDays($index + 1),
                    'is_featured' => $index < 4,
                ],
            );

            $index++;
        }
    }
}
