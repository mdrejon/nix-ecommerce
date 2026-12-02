<?php

namespace App\Console\Commands;

use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Console\Command;

class DemoCatalogCommand extends Command
{
    protected $signature = 'nix:demo-catalog';

    protected $description = 'Import the demo catalogue (63 products with real photos, brands, demo shops) and the demo login accounts.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->call('db:seed', ['--class' => DemoCatalogSeeder::class, '--force' => true]);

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
