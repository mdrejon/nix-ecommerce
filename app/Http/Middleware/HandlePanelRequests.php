<?php

namespace App\Http\Middleware;

use App\Services\Localization\TranslationLoader;
use App\Support\Menu\MenuRegistry;
use App\Support\Settings\SharedSettingsBuilder;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandlePanelRequests extends Middleware
{
    /**
     * The root template loaded for admin and vendor panel pages.
     *
     * @var string
     */
    protected $rootView = 'panel';

    public function __construct(
        protected MenuRegistry $menu,
        protected SharedSettingsBuilder $sharedSettings,
        protected TranslationLoader $translations,
    ) {}

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props shared across all panel requests.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $panel = $request->is('vendor', 'vendor/*') ? 'vendor' : 'admin';
        $vendor = ($panel === 'vendor' && $user !== null) ? $user->currentVendor() : null;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'avatar_url' => null,
                    'roles' => $user->getRoleNames()->values()->all(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                ] : null,
                'vendor' => $vendor ? [
                    'id' => $vendor->id,
                    'name' => $vendor->name,
                    'slug' => $vendor->slug,
                    'logo_url' => null,
                    'status' => $vendor->status,
                ] : null,
            ],
            'panel' => $panel,
            'impersonating' => fn (): bool => $request->hasSession() && $request->session()->has('impersonator_id'),
            'menu' => fn (): array => $this->menu->build($panel, $user),
            'flash' => [
                'success' => fn (): mixed => $request->session()->get('success'),
                'error' => fn (): mixed => $request->session()->get('error'),
                'warning' => fn (): mixed => $request->session()->get('warning'),
                'info' => fn (): mixed => $request->session()->get('info'),
            ],
            'settings' => fn (): array => $this->sharedSettings->panelProps($request),
            'notifications' => fn (): array => [
                'unread_count' => $user ? $user->unreadNotifications()->count() : 0,
            ],
            'locale' => fn (): string => $this->sharedSettings->resolveLocale($request)['code'],
            'direction' => fn (): string => $this->sharedSettings->resolveLocale($request)['direction'],
            'translations' => fn (): array => $this->translations->forLocale(
                $this->sharedSettings->resolveLocale($request)['code']
            ),
            // Route list comes from @routes('<group>') in the root view; only the current URL is shared here.
            'ziggy' => fn (): array => [
                'location' => $request->url(),
            ],
        ];
    }
}
