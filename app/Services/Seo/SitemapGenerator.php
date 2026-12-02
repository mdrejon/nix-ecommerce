<?php

namespace App\Services\Seo;

use App\Enums\ProductStatus;
use App\Enums\VendorStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\SchemaState;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class SitemapGenerator
{
    /**
     * Build XML sitemap string covering storefront pages, categories, products, shops, CMS pages, and blog posts.
     */
    public function buildXml(): string
    {
        $urls = [];

        $urls[] = [
            'loc' => route('home'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '1.0',
        ];

        $urls[] = [
            'loc' => route('categories.index'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'weekly',
            'priority' => '0.8',
        ];

        if (SchemaState::hasTable('categories')) {
            Category::query()
                ->active()
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id')
                ->chunkById(200, function ($categories) use (&$urls): void {
                    foreach ($categories as $category) {
                        $urls[] = [
                            'loc' => route('search.products', ['categories' => $category->slug]),
                            'lastmod' => $this->isoDate($category->updated_at),
                            'changefreq' => 'weekly',
                            'priority' => '0.7',
                        ];
                    }
                });
        }

        if (SchemaState::hasTable('products')) {
            Product::query()
                ->published()
                ->where('status', ProductStatus::Published)
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id')
                ->chunkById(200, function ($products) use (&$urls): void {
                    foreach ($products as $product) {
                        $urls[] = [
                            'loc' => route('products.show', $product->slug),
                            'lastmod' => $this->isoDate($product->updated_at),
                            'changefreq' => 'daily',
                            'priority' => '0.9',
                        ];
                    }
                });
        }

        if (SchemaState::hasTable('vendors')) {
            Vendor::query()
                ->where('status', VendorStatus::Active)
                ->whereNotNull('slug')
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id')
                ->chunkById(200, function ($vendors) use (&$urls): void {
                    foreach ($vendors as $vendor) {
                        $urls[] = [
                            'loc' => route('shop.show', $vendor->slug),
                            'lastmod' => $this->isoDate($vendor->updated_at),
                            'changefreq' => 'weekly',
                            'priority' => '0.7',
                        ];
                    }
                });
        }

        if (SchemaState::hasTable('pages')) {
            DB::table('pages')
                ->where('is_active', true)
                ->whereNull('vendor_id')
                ->where('type', '!=', 'home')
                ->select(['slug', 'updated_at'])
                ->get()
                ->each(function (object $page) use (&$urls): void {
                    $urls[] = [
                        'loc' => route('pages.show', $page->slug),
                        'lastmod' => $this->isoDate($page->updated_at),
                        'changefreq' => 'monthly',
                        'priority' => '0.6',
                    ];
                });
        }

        if (function_exists('module_enabled') && module_enabled('Blog') && SchemaState::hasTable('blog_posts')) {
            DB::table('blog_posts')
                ->where('status', 'published')
                ->where(function ($q): void {
                    $q->whereNull('published_at')->orWhere('published_at', '<=', now());
                })
                ->select(['slug', 'updated_at'])
                ->get()
                ->each(function (object $post) use (&$urls): void {
                    $urls[] = [
                        'loc' => route('blog.show', $post->slug),
                        'lastmod' => $this->isoDate($post->updated_at),
                        'changefreq' => 'weekly',
                        'priority' => '0.6',
                    ];
                });
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $entry) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>'.htmlspecialchars((string) $entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';
            if (! empty($entry['lastmod'])) {
                $xml[] = '    <lastmod>'.$entry['lastmod'].'</lastmod>';
            }
            $xml[] = '    <changefreq>'.$entry['changefreq'].'</changefreq>';
            $xml[] = '    <priority>'.$entry['priority'].'</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return implode("\n", $xml)."\n";
    }

    public function writeToPublic(): string
    {
        $path = public_path('sitemap.xml');
        file_put_contents($path, $this->buildXml());

        return $path;
    }

    protected function isoDate(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toAtomString();
        }

        if (is_string($value) && $value !== '') {
            return date(DATE_ATOM, strtotime($value) ?: time());
        }

        return now()->toAtomString();
    }
}
