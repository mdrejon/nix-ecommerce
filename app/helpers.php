<?php

use App\Support\Modules\ModuleManager;
use App\Support\Settings\SettingsRepository;

if (! function_exists('module_enabled')) {
    /**
     * Determine whether the given module is currently enabled.
     */
    function module_enabled(string $name): bool
    {
        return app(ModuleManager::class)->isEnabled($name);
    }
}

if (! function_exists('setting')) {
    /**
     * Retrieve a setting value by 'group.key', or return the SettingsRepository when no key is passed.
     */
    function setting(?string $key = null, mixed $default = null, ?int $vendorId = null, ?int $userId = null): mixed
    {
        $repository = app(SettingsRepository::class);

        if ($key === null) {
            return $repository;
        }

        return $repository->get($key, $default, $vendorId, $userId);
    }
}
