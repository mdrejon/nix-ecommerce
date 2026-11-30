<?php

namespace App\Support;

use App\Support\Modules\BaseModuleServiceProvider;
use App\Support\Modules\ModuleManager;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class Permissions
{
    /**
     * Core permissions declared by the application.
     *
     * @return array<int, string>
     */
    public static function core(): array
    {
        return [
            // Products & Catalog
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',
            'products.approve',

            // Orders & Sales
            'orders.view',
            'orders.create',
            'orders.edit',
            'orders.delete',

            // Vendors
            'vendors.view',
            'vendors.create',
            'vendors.edit',
            'vendors.delete',
            'vendors.approve',

            // Customers
            'customers.view',
            'customers.create',
            'customers.edit',
            'customers.delete',

            // Users & Roles
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'users.impersonate',
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',

            // Settings
            'settings.view',
            'settings.edit',

            // CMS
            'cms.view',
            'cms.create',
            'cms.edit',
            'cms.delete',

            // Marketing
            'marketing.view',
            'marketing.create',
            'marketing.edit',
            'marketing.delete',

            // Reports
            'reports.view',

            // Finance
            'finance.view',
            'finance.edit',
            'finance.approve',

            // Media
            'media.view',
            'media.create',
            'media.delete',

            // Tools
            'tools.view',
            'tools.edit',
            'tools.cache',

            // Vendor panel permissions
            'vendor.products.view',
            'vendor.products.create',
            'vendor.products.edit',
            'vendor.products.delete',
            'vendor.orders.view',
            'vendor.orders.edit',
            'vendor.customers.view',
            'vendor.customers.create',
            'vendor.customers.edit',
            'vendor.coupons.view',
            'vendor.coupons.create',
            'vendor.coupons.edit',
            'vendor.coupons.delete',
            'vendor.withdrawals.view',
            'vendor.withdrawals.create',
            'vendor.transactions.view',
            'vendor.reviews.view',
            'vendor.reviews.reply',
            'vendor.profile.view',
            'vendor.profile.edit',
            'vendor.staff.view',
            'vendor.staff.create',
            'vendor.staff.edit',
            'vendor.staff.delete',
            'vendor.reports.view',
            'vendor.media.view',
            'vendor.media.create',
        ];
    }

    /**
     * All permissions across core and currently enabled modules.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        $permissions = self::core();

        if (app()->bound(ModuleManager::class)) {
            $manager = app(ModuleManager::class);

            foreach ($manager->enabled() as $module) {
                foreach ($module['providers'] ?? [] as $providerClass) {
                    $provider = app()->getProvider($providerClass);

                    if ($provider instanceof BaseModuleServiceProvider) {
                        $permissions = [...$permissions, ...$provider->permissions()];
                    }
                }
            }
        }

        return array_values(array_unique($permissions));
    }

    /**
     * Create any missing permissions in the database and flush the permission cache.
     */
    public static function syncToDatabase(string $guard = 'web'): int
    {
        $created = 0;

        foreach (self::all() as $name) {
            $permission = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => $guard,
            ]);

            if ($permission->wasRecentlyCreated) {
                $created++;
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $created;
    }
}
