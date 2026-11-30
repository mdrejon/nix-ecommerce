<?php

namespace Modules\GeoLocale\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use App\Support\Settings\SettingsRepository;
use Modules\GeoLocale\Database\Seeders\LocationSeeder;
use Modules\GeoLocale\Services\LocationCache;
use Modules\GeoLocale\Services\LocationResolver;

class GeoLocaleServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LocationCache::class);
        $this->app->singleton(LocationResolver::class, fn ($app) => new LocationResolver(
            $app->make(SettingsRepository::class),
        ));
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'configurations.locations',
            'parent' => 'configurations',
            'label' => 'Locations',
            'route' => 'admin.locations.countries.index',
            'active' => 'admin.locations.*',
            'permission' => 'locations.view',
            'order' => 50,
        ]);

        $menu->add('admin', [
            'key' => 'configurations.geolocale',
            'parent' => 'configurations',
            'label' => 'GeoLocale',
            'route' => 'admin.geolocale.edit',
            'active' => 'admin.geolocale.*',
            'permission' => 'settings.view',
            'order' => 55,
        ]);

        $menu->add('admin', [
            'key' => 'configurations.address_settings',
            'parent' => 'configurations',
            'label' => 'Address Settings',
            'route' => 'admin.address.settings.edit',
            'active' => 'admin.address.settings.*',
            'permission' => 'settings.view',
            'order' => 60,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'locations.view',
            'locations.create',
            'locations.edit',
            'locations.delete',
        ];
    }

    /**
     * @return array<int, class-string>
     */
    public function seeders(): array
    {
        return [
            LocationSeeder::class,
        ];
    }
}
