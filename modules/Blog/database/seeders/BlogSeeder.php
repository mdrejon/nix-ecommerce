<?php

namespace Modules\Blog\Database\Seeders;

use App\Enums\PostStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Blog\Models\BlogCategory;
use Modules\Blog\Models\BlogPost;

class BlogSeeder extends Seeder
{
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

        $articlesDir = base_path('frontend/blog/details');
        $files = is_dir($articlesDir) ? glob($articlesDir.DIRECTORY_SEPARATOR.'*.html') : [];

        $categorySlugs = array_keys($categoryModels);
        $index = 0;

        foreach ($files ?: [] as $filePath) {
            $slug = pathinfo($filePath, PATHINFO_FILENAME);
            $title = $this->extractTitle($filePath) ?: Str::title(str_replace('-', ' ', $slug));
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

    protected function extractTitle(string $path): ?string
    {
        $snippet = @file_get_contents($path, false, null, 0, 8192);
        if (! is_string($snippet)) {
            return null;
        }

        if (preg_match('/<title>(.*?)<\/title>/is', $snippet, $matches)) {
            $clean = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES, 'UTF-8'));

            return Str::before($clean, ' - ') ?: $clean;
        }

        return null;
    }
}
