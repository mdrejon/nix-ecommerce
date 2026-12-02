<?php

namespace App\Services\Catalog;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CategoryTreeCache
{
    public const CACHE_KEY_ACTIVE = 'catalog:categories:tree:active';

    public const CACHE_KEY_ALL = 'catalog:categories:tree:all';

    /**
     * Build and cache the nested category tree.
     *
     * @return list<array<string, mixed>>
     */
    public function tree(bool $activeOnly = true): array
    {
        $key = $activeOnly ? self::CACHE_KEY_ACTIVE : self::CACHE_KEY_ALL;

        return Cache::rememberForever($key, function () use ($activeOnly): array {
            $query = Category::query()
                ->with(['icon:id,disk,directory,filename', 'image:id,disk,directory,filename,conversions'])
                ->orderBy('sort_order')
                ->orderBy('name');

            if ($activeOnly) {
                $query->where('is_active', true);
            }

            $categories = $query->get();

            $productCounts = DB::table('category_product')
                ->selectRaw('category_id, COUNT(*) as total')
                ->groupBy('category_id')
                ->pluck('total', 'category_id');

            return $this->buildBranch($categories, null, $productCounts);
        });
    }

    /**
     * Flattened list of categories for parent dropdowns.
     *
     * @return list<array{id: int, name: string, depth: int, parent_id: ?int}>
     */
    public function flatOptions(?int $excludeSubtreeId = null): array
    {
        $excludedIds = [];
        if ($excludeSubtreeId !== null) {
            $excluded = Category::query()->find($excludeSubtreeId);
            if ($excluded !== null) {
                $excludedIds = $excluded->descendantIds(includeSelf: true);
            }
        }

        $flat = [];
        $this->flattenBranch($this->tree(activeOnly: false), $flat, $excludedIds);

        return $flat;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forget(self::CACHE_KEY_ALL);
    }

    /**
     * @param  Collection<int, Category>  $all
     * @param  Collection<int|string, mixed>  $productCounts
     * @return list<array<string, mixed>>
     */
    protected function buildBranch(Collection $all, ?int $parentId, Collection $productCounts): array
    {
        $branch = [];

        foreach ($all->where('parent_id', $parentId) as $category) {
            $branch[] = [
                'id' => $category->id,
                'parent_id' => $category->parent_id,
                'name' => $category->name,
                'slug' => $category->slug,
                'depth' => (int) $category->depth,
                'path' => $category->path,
                'sort_order' => (int) $category->sort_order,
                'icon' => $category->icon?->url,
                'image' => $category->image?->url,
                'is_active' => (bool) $category->is_active,
                'is_featured' => (bool) $category->is_featured,
                'is_searchable' => (bool) $category->is_searchable,
                'show_in_menu' => (bool) $category->show_in_menu,
                'commission_rate' => $category->commission_rate,
                'view_mode' => $category->view_mode?->value ?? 'grid',
                'products_count' => (int) ($productCounts[$category->id] ?? 0),
                'children' => $this->buildBranch($all, $category->id, $productCounts),
            ];
        }

        return $branch;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  list<array{id: int, name: string, depth: int, parent_id: ?int}>  $flat
     * @param  list<int>  $excludedIds
     */
    protected function flattenBranch(array $nodes, array &$flat, array $excludedIds): void
    {
        foreach ($nodes as $node) {
            if (in_array((int) $node['id'], $excludedIds, true)) {
                continue;
            }

            $flat[] = [
                'id' => (int) $node['id'],
                'name' => (string) $node['name'],
                'depth' => (int) $node['depth'],
                'parent_id' => $node['parent_id'],
            ];

            if (! empty($node['children'])) {
                $this->flattenBranch($node['children'], $flat, $excludedIds);
            }
        }
    }
}
