<?php

namespace Modules\Inventory\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\Supplier;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('inventory:bootstrap');

        if (! InventoryLocation::query()->whereNull('vendor_id')->where('slug', 'secondary-warehouse')->exists()) {
            InventoryLocation::query()->create([
                'vendor_id' => null,
                'name' => 'Secondary Warehouse',
                'slug' => 'secondary-warehouse',
                'email' => 'warehouse2@nixecommerce.test',
                'phone' => '+8801700000002',
                'address' => 'Plot 42, Tejgaon Industrial Area',
                'city_name' => 'Dhaka',
                'zip' => '1208',
                'is_default' => false,
                'is_active' => true,
            ]);
        }

        if (! Supplier::query()->whereNull('vendor_id')->where('name', 'Apex Global Distributors')->exists()) {
            Supplier::query()->create([
                'vendor_id' => null,
                'name' => 'Apex Global Distributors',
                'company_name' => 'Apex Global Ltd.',
                'email' => 'supply@apexglobal.test',
                'phone' => '+8801700000010',
                'address' => 'House 18, Banani',
                'city' => 'Dhaka',
                'zip' => '1213',
                'is_active' => true,
            ]);
        }
    }
}
