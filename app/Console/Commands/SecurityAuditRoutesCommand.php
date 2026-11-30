<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

class SecurityAuditRoutesCommand extends Command
{
    protected $signature = 'security:audit-routes {--strict : Also verify production environment safety settings like APP_DEBUG=false}';

    protected $description = 'Audit all panel, account, and API routes for authentication and authorization middleware.';

    /** @var list<string> */
    protected const PUBLIC_PANEL_EXCEPTIONS = [
        'admin.login',
        'admin.login.store',
        'admin.logout',
    ];

    /** @var list<string> */
    protected const PUBLIC_API_EXCEPTIONS = [
        'api.v1.auth.token',
        'api.v1.categories.index',
        'api.v1.products.index',
        'api.v1.products.show',
    ];

    public function handle(): int
    {
        $routes = RouteFacade::getRoutes()->getRoutes();
        $violations = [];
        $checked = 0;

        /** @var Route $route */
        foreach ($routes as $route) {
            $name = (string) ($route->getName() ?? '');
            $uri = ltrim($route->uri(), '/');
            $middleware = $route->gatherMiddleware();

            if (str_starts_with($uri, 'admin') || str_starts_with($name, 'admin.')) {
                if (in_array($name, self::PUBLIC_PANEL_EXCEPTIONS, true)) {
                    continue;
                }
                $checked++;
                if (! $this->hasAuth($middleware) || ! in_array('panel.access:admin', $middleware, true)) {
                    $violations[] = "ADMIN [{$uri}] ({$name}) missing auth or panel.access:admin";
                }
            } elseif (str_starts_with($uri, 'vendor') || str_starts_with($name, 'vendor.')) {
                $checked++;
                if (! $this->hasAuth($middleware) || ! in_array('panel.access:vendor', $middleware, true)) {
                    $violations[] = "VENDOR [{$uri}] ({$name}) missing auth or panel.access:vendor";
                }
            } elseif (str_starts_with($uri, 'account') || str_starts_with($name, 'account.')) {
                $checked++;
                if (! $this->hasAuth($middleware)) {
                    $violations[] = "ACCOUNT [{$uri}] ({$name}) missing auth middleware";
                }
            } elseif (str_starts_with($uri, 'delivery') || str_starts_with($name, 'delivery.')) {
                $checked++;
                if (! $this->hasAuth($middleware) || ! in_array('panel.access:delivery', $middleware, true)) {
                    $violations[] = "DELIVERY [{$uri}] ({$name}) missing auth or panel.access:delivery";
                }
            } elseif (str_starts_with($uri, 'api/v1') || str_starts_with($name, 'api.v1.')) {
                $checked++;
                if (! in_array('api.enabled', $middleware, true)) {
                    $violations[] = "API [{$uri}] ({$name}) missing api.enabled middleware";
                }
                if (! in_array($name, self::PUBLIC_API_EXCEPTIONS, true) && ! in_array('auth:sanctum', $middleware, true)) {
                    $violations[] = "API [{$uri}] ({$name}) missing auth:sanctum middleware";
                }
            }
        }

        if ($this->option('strict')) {
            if ((bool) config('app.debug')) {
                $violations[] = 'CONFIG APP_DEBUG is true (must be false in production).';
            }
            if (empty(config('app.key'))) {
                $violations[] = 'CONFIG APP_KEY is empty.';
            }
        }

        if ($violations !== []) {
            foreach ($violations as $violation) {
                $this->error($violation);
            }

            return self::FAILURE;
        }

        $this->info("Security route audit passed: {$checked} protected routes verified.");

        return self::SUCCESS;
    }

    /**
     * @param  array<int, mixed>  $middleware
     */
    protected function hasAuth(array $middleware): bool
    {
        foreach ($middleware as $item) {
            if (is_string($item) && ($item === 'auth' || str_starts_with($item, 'auth:') || str_contains($item, 'Authenticate'))) {
                return true;
            }
        }

        return false;
    }
}
