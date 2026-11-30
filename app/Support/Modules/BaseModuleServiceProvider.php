<?php

namespace App\Support\Modules;

use App\Services\Dashboard\DashboardWidgetRegistry;
use App\Services\Payments\PaymentManager;
use App\Support\Menu\MenuRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\FileViewFinder;
use Modules\CMS\Services\HomeSectionRegistry;
use ReflectionClass;

abstract class BaseModuleServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the module's migrations, translations, routes, and registries.
     */
    public function boot(): void
    {
        $root = $this->modulePath();

        if (is_dir($migrations = $root.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations')) {
            $this->loadMigrationsFrom($migrations);
        }

        if (is_dir($lang = $root.DIRECTORY_SEPARATOR.'lang')) {
            $this->loadJsonTranslationsFrom($lang);
        }

        $pagesPath = $root.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'Pages';
        if (is_dir($pagesPath)) {
            $moduleName = basename($root);
            $this->app->afterResolving('inertia.testing.view-finder', function (FileViewFinder $finder) use ($moduleName, $pagesPath): void {
                $finder->addNamespace($moduleName, $pagesPath);
            });

            if ($this->app->bound('inertia.testing.view-finder')) {
                $this->app->make('inertia.testing.view-finder')->addNamespace($moduleName, $pagesPath);
            }
        }

        $this->registerModuleRoutes($root);

        if (class_exists(MenuRegistry::class) && $this->app->bound(MenuRegistry::class)) {
            $this->menu($this->app->make(MenuRegistry::class));
        }

        $gateways = $this->paymentGateways();
        if ($gateways !== [] && $this->app->bound(PaymentManager::class)) {
            $moduleName = basename($root);
            $manager = $this->app->make(PaymentManager::class);

            foreach ($gateways as $gatewayClass) {
                $manager->register($this->app->make($gatewayClass), $moduleName);
            }
        }

        $sections = $this->homeSections();
        if ($sections !== [] && $this->app->bound(HomeSectionRegistry::class)) {
            $registry = $this->app->make(HomeSectionRegistry::class);

            foreach ($sections as $definition) {
                $registry->registerComponent($definition);
            }
        }

        $widgets = $this->dashboardWidgets();
        if ($widgets !== [] && $this->app->bound(DashboardWidgetRegistry::class)) {
            $widgetRegistry = $this->app->make(DashboardWidgetRegistry::class);

            foreach ($widgets as $definition) {
                $widgetRegistry->register($definition);
            }
        }
    }

    /**
     * Register admin, vendor, and storefront routes for the module when present.
     */
    protected function registerModuleRoutes(string $root): void
    {
        $routesDir = $root.DIRECTORY_SEPARATOR.'routes';

        if (is_file($adminRoutes = $routesDir.DIRECTORY_SEPARATOR.'admin.php')) {
            Route::middleware(['web', 'panel', 'auth', 'panel.access:admin'])
                ->prefix('admin')
                ->name('admin.')
                ->group($adminRoutes);
        }

        if (is_file($vendorRoutes = $routesDir.DIRECTORY_SEPARATOR.'vendor.php')) {
            Route::middleware(['web', 'panel', 'auth', 'panel.access:vendor'])
                ->prefix('vendor')
                ->name('vendor.')
                ->group($vendorRoutes);
        }

        if (is_file($webRoutes = $routesDir.DIRECTORY_SEPARATOR.'web.php')) {
            Route::middleware(['web', 'storefront'])
                ->group($webRoutes);
        }

        if (is_file($accountRoutes = $routesDir.DIRECTORY_SEPARATOR.'account.php')) {
            Route::middleware(['web', 'storefront', 'auth'])
                ->prefix('account')
                ->name('account.')
                ->group($accountRoutes);
        }
    }

    /**
     * Resolve the module's root directory from the concrete provider file location.
     */
    protected function modulePath(): string
    {
        $file = (new ReflectionClass($this))->getFileName();

        return dirname((string) $file, 2);
    }

    /**
     * Register sidebar menu items for this module.
     */
    public function menu(MenuRegistry $menu): void {}

    /**
     * Permissions declared by this module.
     *
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [];
    }

    /**
     * Payment gateway classes registered by this module.
     *
     * @return array<int, class-string>
     */
    public function paymentGateways(): array
    {
        return [];
    }

    /**
     * Home page builder section definitions registered by this module.
     *
     * @return array<int, array<string, mixed>>
     */
    public function homeSections(): array
    {
        return [];
    }

    /**
     * Dashboard widgets registered by this module.
     *
     * @return array<int, array<string, mixed>>
     */
    public function dashboardWidgets(): array
    {
        return [];
    }

    /**
     * Lifecycle hook executed when the module is enabled via ModuleManager.
     */
    public function onEnable(): void {}
}
