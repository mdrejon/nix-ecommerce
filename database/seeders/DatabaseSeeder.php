<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\CMS\Database\Seeders\CmsPageSeeder;
use Modules\CMS\Database\Seeders\SliderSeeder;
use Modules\GeoLocale\Database\Seeders\LocationSeeder;
use Modules\MenuBuilder\Database\Seeders\MenuSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            CurrencySeeder::class,
            LanguageSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            UnitSeeder::class,
            OrderStatusSeeder::class,
            NotificationSeeder::class,
            SliderSeeder::class,
            CmsPageSeeder::class,
            MenuSeeder::class,
            DemoCatalogSeeder::class,
            DemoStorefrontMediaSeeder::class,
        ]);
    }
}
