<?php

use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Middleware\EnsureAccountVerified;
use App\Http\Middleware\EnsurePanelAccess;
use App\Http\Middleware\EnsurePublicApiEnabled;
use App\Http\Middleware\HandlePanelRequests;
use App\Http\Middleware\HandleStorefrontRequests;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocaleAndCurrency;
use App\Http\Responses\LoginResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Fallback for uploaded media when public/storage is not symlinked (no session, no cookies).
            Route::get('storage/{path}', PublicStorageController::class)
                ->where('path', '.*')
                ->name('storage.public');

            Route::middleware(['web', 'storefront'])
                ->group(base_path('routes/web.php'));

            Route::middleware(['web', 'storefront'])
                ->group(base_path('routes/auth.php'));

            Route::middleware(['web', 'storefront', 'auth'])
                ->prefix('account')
                ->name('account.')
                ->group(base_path('routes/account.php'));

            Route::middleware(['web', 'panel'])
                ->prefix('admin')
                ->name('admin.')
                ->group(function (): void {
                    Route::middleware('guest')->group(function (): void {
                        Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
                        Route::post('/login', [AdminLoginController::class, 'store'])
                            ->middleware('throttle:login')
                            ->name('login.store');
                    });

                    Route::post('/logout', [AdminLoginController::class, 'destroy'])
                        ->middleware('auth')
                        ->name('logout');
                });

            Route::middleware(['web', 'panel', 'auth', 'panel.access:admin'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware(['web', 'panel', 'auth', 'panel.access:vendor'])
                ->prefix('vendor')
                ->name('vendor.')
                ->group(base_path('routes/vendor.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocaleAndCurrency::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeadersMiddleware::class,
        ]);

        // Signed-in users who open a guest page (e.g. /login) go to their own dashboard.
        $middleware->redirectUsersTo(fn (Request $request): string => LoginResponse::homeFor($request->user()));

        $middleware->validateCsrfTokens(except: [
            'payment/*/callback',
            'payment/*/webhook',
        ]);

        $middleware->alias([
            'storefront' => HandleStorefrontRequests::class,
            'panel' => HandlePanelRequests::class,
            'panel.access' => EnsurePanelAccess::class,
            'account.verified' => EnsureAccountVerified::class,
            'api.enabled' => EnsurePublicApiEnabled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            if (config('app.debug') || $request->is('api/*') || $request->expectsJson()) {
                return $response;
            }

            if (! in_array($status, [403, 404, 419, 500, 503], true)) {
                return $response;
            }

            if ($status === 419) {
                return back()->with([
                    'error' => __('The page expired, please try again.'),
                ]);
            }

            $isPanel = $request->is('admin', 'admin/*', 'vendor', 'vendor/*');
            Inertia::setRootView($isPanel ? 'panel' : 'storefront');

            return Inertia::render('Errors/Show', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
