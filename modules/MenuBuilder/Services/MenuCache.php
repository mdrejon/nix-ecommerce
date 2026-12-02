<?php

namespace Modules\MenuBuilder\Services;

use App\Enums\MenuItemType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Support\SchemaState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Modules\CMS\Models\Page;
use Modules\MenuBuilder\Models\Menu;
use Modules\MenuBuilder\Models\MenuItem;

class MenuCache
{
    protected const VERSION_KEY = 'menu_builder:version';

    /**
     * Standard storefront menu locations.
     *
     * @var list<string>
     */
    public const LOCATIONS = [
        'header',
        'header_categories',
        'footer_1',
        'footer_2',
        'footer_3',
        'mobile',
        'account',
    ];

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function allForStorefront(?string $locale = null): array
    {
        $resolvedLocale = $locale ?? app()->getLocale();
        $version = $this->version();

        // One cache entry for all locations (one cache read per request instead of seven).
        return Cache::memo()->rememberForever(
            "menu_builder:v{$version}:all:{$resolvedLocale}",
            function () use ($resolvedLocale): array {
                $result = [];
                foreach (self::LOCATIONS as $location) {
                    $result[$location] = $this->forLocation($location, $resolvedLocale);
                }

                return $result;
            },
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forLocation(string $location, ?string $locale = null): array
    {
        if (! SchemaState::hasTable('menus') || ! SchemaState::hasTable('menu_items')) {
            return [];
        }

        $resolvedLocale = $locale ?? app()->getLocale();
        $version = $this->version();

        return Cache::memo()->rememberForever(
            "menu_builder:v{$version}:{$location}:{$resolvedLocale}",
            function () use ($location, $resolvedLocale): array {
                $menu = Menu::query()->where('location', $location)->first();
                if ($menu === null) {
                    return [];
                }

                $items = $menu->items()
                    ->where('is_active', true)
                    ->with(['linkable', 'translations'])
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                return $this->buildBranch($items, null, $resolvedLocale);
            },
        );
    }

    public function forgetAll(): void
    {
        Cache::memo()->forever(self::VERSION_KEY, $this->version() + 1);
    }

    protected function version(): int
    {
        return (int) Cache::memo()->get(self::VERSION_KEY, 1);
    }

    /**
     * @param  Collection<int, MenuItem>  $all
     * @return list<array<string, mixed>>
     */
    protected function buildBranch(Collection $all, ?int $parentId, string $locale): array
    {
        $branch = [];

        foreach ($all->where('parent_id', $parentId) as $item) {
            $url = $this->resolveUrl($item);
            if ($url === null) {
                continue;
            }

            $branch[] = [
                'id' => $item->id,
                'label' => (string) $item->translated('label', $locale),
                'type' => $item->type?->value ?? 'custom',
                'url' => $url,
                'target' => $item->target ?: '_self',
                'icon' => $item->icon,
                'children' => $this->buildBranch($all, $item->id, $locale),
            ];
        }

        return $branch;
    }

    /**
     * Resolve URL for a menu item, returning null when a linked entity was deleted or deactivated.
     */
    protected function resolveUrl(MenuItem $item): ?string
    {
        $type = $item->type;

        if (in_array($type, [MenuItemType::Page, MenuItemType::Category, MenuItemType::Product, MenuItemType::Brand], true)) {
            $target = $item->linkable;
            if (! $target instanceof Model) {
                return null;
            }

            if (isset($target->is_active) && ! $target->is_active) {
                return null;
            }

            return match (true) {
                $target instanceof Page => '/page/'.$target->slug,
                $target instanceof Category => '/search-products?categories='.$target->slug,
                $target instanceof Product => '/products/'.$target->slug,
                $target instanceof Brand => '/search-products?brands='.$target->slug,
                default => null,
            };
        }

        if ($type === MenuItemType::Blog) {
            if (! Route::has('blog.index')) {
                return null;
            }

            if ($item->linkable instanceof Model && isset($item->linkable->slug)) {
                return route('blog.show', $item->linkable->slug);
            }

            return route('blog.index');
        }

        if ($type === MenuItemType::Route && ! empty($item->route_name)) {
            return Route::has($item->route_name) ? route($item->route_name) : ($item->url ?: '#');
        }

        return $item->url ?: '#';
    }
}
