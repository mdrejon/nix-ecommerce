<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanelAccess
{
    /**
     * Ensure the authenticated user has access to the requested panel ('admin' or 'vendor').
     */
    public function handle(Request $request, Closure $next, string $panel = 'admin'): Response
    {
        $user = $request->user();

        if ($user === null) {
            if ($panel === 'admin' && Route::has('admin.login')) {
                return redirect()->route('admin.login');
            }

            return redirect()->route('login');
        }

        if ($panel === 'admin') {
            if (! $user->isAdmin()) {
                abort(403);
            }

            return $next($request);
        }

        if ($panel === 'delivery') {
            if (! $user->hasRole('delivery-man')) {
                abort(403);
            }

            return $next($request);
        }

        if ($panel === 'vendor') {
            $vendor = $user->currentVendor();

            if ($vendor === null) {
                abort(403);
            }

            if ($vendor->status === 'pending') {
                if (! $request->routeIs('vendor.dashboard', 'vendor.profile*', 'vendor.kyc*')) {
                    abort(403);
                }

                return $next($request);
            }

            if ($vendor->status !== 'active') {
                abort(403);
            }

            return $next($request);
        }

        abort(403);
    }
}
