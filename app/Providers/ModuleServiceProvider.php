<?php

namespace App\Providers;

use App\Support\Modules\ModuleManager;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Register the ModuleManager singleton and enabled module providers.
     */
    public function register(): void
    {
        $this->app->singleton(ModuleManager::class, function (): ModuleManager {
            return new ModuleManager(
                base_path('modules'),
                storage_path('app/modules_statuses.json'),
            );
        });

        /** @var ModuleManager $manager */
        $manager = $this->app->make(ModuleManager::class);

        foreach ($manager->enabled() as $module) {
            foreach ($module['providers'] as $providerClass) {
                if (class_exists($providerClass)) {
                    $this->app->register($providerClass);
                }
            }
        }
    }

    /**
     * Load migrations for pre-scaffolded module directories that do not yet have a module.json.
     */
    public function boot(): void
    {
        foreach (glob(base_path('modules/*'), GLOB_ONLYDIR) ?: [] as $moduleDir) {
            if (is_file($moduleDir.DIRECTORY_SEPARATOR.'module.json')) {
                continue;
            }

            if (is_dir($migrations = $moduleDir.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations')) {
                $this->loadMigrationsFrom($migrations);
            }
        }
    }
}
