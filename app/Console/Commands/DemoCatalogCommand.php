<?php

namespace App\Console\Commands;

use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\DemoStorefrontMediaSeeder;
use Illuminate\Console\Command;

class DemoCatalogCommand extends Command
{
    protected $signature = 'nix:demo-catalog';

    protected $description = 'Import the demo catalogue (63 products with real photos, brands, demo shops) the demo login accounts, and fill empty storefront image slots (slides, banners, category icons, shop logos).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->call('db:seed', ['--class' => DemoCatalogSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => DemoStorefrontMediaSeeder::class, '--force' => true]);

        $this->newLine();
        $this->table(['Panel', 'Email', 'Password'], [
            ['Admin (super-admin) — /admin/login', 'admin@admin.com', DemoCatalogSeeder::DEMO_PASSWORD],
            ['Vendor (GameZone BD) — /login', 'vendor@vendor.com', DemoCatalogSeeder::DEMO_PASSWORD],
            ['Vendor (Style Hub BD) — /login', 'fashion@vendor.com', DemoCatalogSeeder::DEMO_PASSWORD],
            ['Customer — /login', 'customer@customer.com', DemoCatalogSeeder::DEMO_PASSWORD],
        ]);

        return self::SUCCESS;
    }
}
