<?php

namespace App\Http\Middleware;

use App\Services\Localization\TranslationLoader;
use App\Services\Marketing\PopupResolver;
use App\Services\Storefront\CategoryTreeService;
use App\Support\Settings\SharedSettingsBuilder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Modules\MenuBuilder\Services\MenuCache;

class HandleStorefrontRequests extends Middleware
{
    public function __construct(
        protected SharedSettingsBuilder $sharedSettings,
        protected TranslationLoader $translations,
    ) {}

    /**
     * The root template loaded for storefront and customer account pages.
     *
     * @var string
     */
    protected $rootView = 'storefront';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props shared across all storefront requests.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $localeCode = $this->sharedSettings->resolveLocale($request)['code'];

        // Heavy, rarely-changing props are sent once and then kept by the client across visits
        // (re-sent when the locale changes or after 10 minutes).
        $onceFor = fn (string $key, callable $resolver) => Inertia::once($resolver)
            ->as("{$key}.{$localeCode}")
            ->until(now()->addMinutes(10));

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar_url' => $user->avatar?->url,
                ] : null,
            ],
            'cart' => fn (): array => [
                'count' => 0,
                'subtotal' => 0,
            ],
            'wishlist' => fn (): array => [
                'count' => 0,
                'ids' => [],
            ],
            'settings' => fn (): array => $this->sharedSettings->storefrontProps($request),
            'locale' => fn (): string => $this->sharedSettings->resolveLocale($request)['code'],
            'direction' => fn (): string => $this->sharedSettings->resolveLocale($request)['direction'],
            'translations' => $onceFor('translations', fn (): array => $this->translations->forLocale($localeCode)),
            'menus' => $onceFor('menus', fn (): array => class_exists(MenuCache::class)
                ? app(MenuCache::class)->allForStorefront()
                : [
                    'header' => [],
                    'header_categories' => [],
                    'footer_1' => [],
                    'footer_2' => [],
                    'footer_3' => [],
                    'mobile' => [],
                ]),
            'categories_nav' => $onceFor('categories_nav', fn (): array => app(CategoryTreeService::class)->tree(menuOnly: true)),
            'popup' => fn (): ?array => app(PopupResolver::class)->forRequest($request),
            'impersonating' => fn (): bool => $request->hasSession() && $request->session()->has('impersonator_id'),
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
                'warning' => fn (): mixed => $request->session()->get('warning'),
                'info' => fn (): mixed => $request->session()->get('info'),
            ],
            // Route list comes from @routes('<group>') in the root view; only the current URL is shared here.
            'ziggy' => fn (): array => [
                'location' => $request->url(),
            ],
        ];
    }
}
