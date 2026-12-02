<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return redirect()->to(route('account.dashboard'));
        }

        return self::redirectFor($request, $user);
    }

    /**
     * Send a freshly signed-in user to their own dashboard: admins to the admin panel, vendors to the
     * vendor panel, delivery men to the delivery panel, everybody else to their account.
     *
     * Panel users go straight to their panel; a remembered URL is only honoured when it is inside
     * that same panel. Customers keep the usual "back to where you were" behaviour.
     */
    public static function redirectFor(Request $request, User $user): RedirectResponse
    {
        $panelPrefix = self::panelPrefixFor($user);

        if ($panelPrefix === null) {
            return self::intendedOr($request, route('account.dashboard'), ['/admin', '/vendor', '/delivery']);
        }

        return self::intendedWithin($request, self::homeFor($user), $panelPrefix);
    }

    /**
     * Whether the user belongs to a back-office panel (admin, vendor or delivery).
     */
    public static function hasPanel(User $user): bool
    {
        return self::panelPrefixFor($user) !== null;
    }

    /**
     * The dashboard URL a user lands on after signing in.
     */
    public static function homeFor(?User $user): string
    {
        return match (self::panelPrefixFor($user)) {
            '/admin' => route('admin.dashboard'),
            '/vendor' => route('vendor.dashboard'),
            '/delivery' => route('delivery.index'),
            default => route('account.dashboard'),
        };
    }

    /**
     * Redirect to the URL stored before login unless it points into a panel this user cannot open
     * (e.g. a guest visited /vendor, then signed in as a customer), in which case use the fallback.
     *
     * @param  list<string>  $blockedPrefixes  path prefixes such as '/vendor'
     */
    public static function intendedOr(Request $request, string $fallback, array $blockedPrefixes): RedirectResponse
    {
        $intended = self::pullIntended($request);

        if ($intended === null) {
            return redirect()->to($fallback);
        }

        $path = self::pathOf($intended);

        foreach ($blockedPrefixes as $prefix) {
            if (self::pathIsUnder($path, $prefix)) {
                return redirect()->to($fallback);
            }
        }

        return redirect()->to($intended);
    }

    /**
     * Redirect to the remembered URL only when it lives under `$prefix`; otherwise go to `$fallback`.
     */
    public static function intendedWithin(Request $request, string $fallback, string $prefix): RedirectResponse
    {
        $intended = self::pullIntended($request);

        if ($intended !== null && self::pathIsUnder(self::pathOf($intended), $prefix)) {
            return redirect()->to($intended);
        }

        return redirect()->to($fallback);
    }

    /**
     * The URL prefix of the back-office panel this user belongs to, or null for storefront-only users.
     */
    protected static function panelPrefixFor(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        if ($user->isAdmin()) {
            return '/admin';
        }

        if ($user->isVendor()) {
            return '/vendor';
        }

        if ($user->hasRole('delivery-man') && Route::has('delivery.index')) {
            return '/delivery';
        }

        return null;
    }

    protected static function pullIntended(Request $request): ?string
    {
        $intended = $request->hasSession() ? $request->session()->pull('url.intended') : null;

        return is_string($intended) && $intended !== '' ? $intended : null;
    }

    protected static function pathOf(string $url): string
    {
        return '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');
    }

    protected static function pathIsUnder(string $path, string $prefix): bool
    {
        return $path === $prefix || str_starts_with($path, $prefix.'/');
    }
}
