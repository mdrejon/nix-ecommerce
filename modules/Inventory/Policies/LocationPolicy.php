<?php

namespace Modules\Inventory\Policies;

class LocationPolicy extends VendorScopedPolicy
{
    protected function adminViewPermission(): string
    {
        return 'inventory.locations.view';
    }

    protected function adminManagePermission(): string
    {
        return 'inventory.locations.manage';
    }

    protected function vendorPermission(): string
    {
        return 'vendor.inventory.locations.manage';
    }
}
