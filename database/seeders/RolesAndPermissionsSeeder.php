<?php

namespace Database\Seeders;

use App\Enums\Panel;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed core roles and permissions idempotently.
     */
    public function run(): void
    {
        Permissions::syncToDatabase('web');

        $allPermissions = Permissions::all();
        $adminPermissions = array_values(array_filter(
            $allPermissions,
            static fn (string $permission): bool => ! str_starts_with($permission, 'vendor.'),
        ));
        $vendorPermissions = array_values(array_filter(
            $allPermissions,
            static fn (string $permission): bool => str_starts_with($permission, 'vendor.'),
        ));

        $superAdmin = Role::updateOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'web'],
            ['display_name' => 'Super Admin', 'panel' => Panel::Admin, 'is_system' => true],
        );
        $superAdmin->syncPermissions([]);

        $admin = Role::updateOrCreate(
            ['name' => 'admin', 'guard_name' => 'web'],
            ['display_name' => 'Admin', 'panel' => Panel::Admin, 'is_system' => true],
        );
        $admin->syncPermissions($adminPermissions);

        $vendor = Role::updateOrCreate(
            ['name' => 'vendor', 'guard_name' => 'web'],
            ['display_name' => 'Vendor', 'panel' => Panel::Vendor, 'is_system' => true],
        );
        $vendor->syncPermissions($vendorPermissions);

        $vendorStaff = Role::updateOrCreate(
            ['name' => 'vendor-staff', 'guard_name' => 'web'],
            ['display_name' => 'Vendor Staff', 'panel' => Panel::Vendor, 'is_system' => true],
        );
        $vendorStaff->syncPermissions([
            'vendor.products.view',
            'vendor.orders.view',
            'vendor.reviews.view',
        ]);

        Role::updateOrCreate(
            ['name' => 'customer', 'guard_name' => 'web'],
            ['display_name' => 'Customer', 'panel' => Panel::Storefront, 'is_system' => true],
        );

        if (module_enabled('Delivery')) {
            Role::updateOrCreate(
                ['name' => 'delivery-man', 'guard_name' => 'web'],
                ['display_name' => 'Delivery Man', 'panel' => Panel::Delivery, 'is_system' => true],
            );
        }
    }
}
