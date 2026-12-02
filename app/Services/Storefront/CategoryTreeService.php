<?php

namespace App\Services\Storefront;

use App\Models\Category;
use App\Models\Product;
use App\Support\SchemaState;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CategoryTreeService
{
    public const CACHE_KEY = 'storefront.category_tree';

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Full active category tree with published product counts.
     *
     * @return list<array<string, mixed>>
     */
    public function tree(bool $menuOnly = false): array
    {
        if (! SchemaState::hasTable('categories') || ! SchemaState::hasTable('products')) {
            return [];
        }

        $all = Cache::remember(self::CACHE_KEY, now()->addMinutes(15), function (): array {
            $publishedIds = Product::query()->published()->pluck('products.id');

            $directCounts = DB::table('category_product')
                ->whereIn('product_id', $publishedIds)
                ->selectRaw('category_id, COUNT(DISTINCT product_id) as cnt')
                ->groupBy('category_id')
                ->pluck('cnt', 'category_id')
                ->all();

            $categories = Category::query()
                ->active()
                ->with(['icon:id,disk,directory,filename', 'image:id,disk,directory,filename,conversions', 'banner:id,disk,directory,filename'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            return $categories->map(fn (Category $cat): array => [
                'id' => $cat->id,
                'parent_id' => $cat->parent_id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'depth' => $cat->depth,
                'show_in_menu' => (bool) $cat->show_in_menu,
                'is_featured' => (bool) $cat->is_featured,
                'icon_url' => $cat->icon?->url,
                'image_url' => $cat->image?->url,
                'banner_url' => $cat->banner?->url,
                'direct_count' => (int) ($directCounts[$cat->id] ?? 0),
                'products_count' => (int) ($directCounts[$cat->id] ?? 0),
            ])->values()->all();
        });

        $items = collect($all);
        if ($menuOnly) {
            $items = $items->where('show_in_menu', true);
        }

        return $this->nestBranch($items, null);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    protected function nestBranch(Collection $items, ?int $parentId): array
    {
        return $items
            ->filter(fn (array $item): bool => $item['parent_id'] === $parentId)
            ->map(function (array $item) use ($items): array {
                $children = $this->nestBranch($items, (int) $item['id']);
                $childrenTotal = array_sum(array_column($children, 'products_count'));

                $item['products_count'] = $item['direct_count'] + $childrenTotal;
                $item['children'] = $children;

                return $item;
            })
            ->values()
            ->all();
    }
}
