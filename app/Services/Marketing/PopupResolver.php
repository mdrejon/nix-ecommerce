<?php

namespace App\Services\Marketing;

use App\Http\Resources\Marketing\PopupResource;
use App\Models\Popup;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PopupResolver
{
    public const CACHE_KEY = 'marketing.active_popups';

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Resolve the highest-priority scheduled popup matching the current storefront request.
     *
     * @return array<string, mixed>|null
     */
    public function forRequest(Request $request): ?array
    {
        if (! $request->isMethod('GET') || $request->is('admin', 'admin/*', 'vendor', 'vendor/*', 'api/*')) {
            return null;
        }

        if (! Schema::hasTable('popups')) {
            return null;
        }

        $pageKeys = $this->resolvePageKeys($request);
        $path = '/'.ltrim($request->path(), '/');
        $now = Carbon::now();

        // Only scalar ids are cached: the cache store refuses to unserialize objects (`cache.serializable_classes`).
        /** @var list<int> $popupIds */
        $popupIds = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), static fn (): array => Popup::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all());

        if ($popupIds === []) {
            return null;
        }

        /** @var Collection<int, Popup> $popups */
        $popups = Popup::query()
            ->with(['image', 'logo'])
            ->whereKey($popupIds)
            ->orderByDesc('id')
            ->get();

        $matched = $popups->first(
            static fn (Popup $popup): bool => $popup->isWithinSchedule($now) && $popup->matchesPage($pageKeys, $path)
        );

        if ($matched === null) {
            return null;
        }

        return (new PopupResource($matched))->resolve($request);
    }

    /**
     * @return list<string>
     */
    protected function resolvePageKeys(Request $request): array
    {
        $path = trim($request->path(), '/');
        $routeName = (string) ($request->route()?->getName() ?? '');

        if ($path === '' || $routeName === 'home') {
            return ['home', 'index'];
        }

        $segment = explode('/', $path)[0];

        return match ($segment) {
            'products', 'product' => ['product', 'products'],
            'categories', 'category' => ['category', 'categories'],
            'search-products' => ['search', 'product', 'products'],
            'shop' => ['shop', 'vendor'],
            'page' => ['page'],
            'blogs', 'blog' => ['blog'],
            'carts' => ['cart'],
            'checkout' => ['checkout'],
            'compare' => ['compare'],
            'coupon' => ['coupon'],
            'account' => ['account'],
            default => [$segment],
        };
    }
}
