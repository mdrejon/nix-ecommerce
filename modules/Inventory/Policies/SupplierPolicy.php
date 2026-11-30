<?php

namespace Modules\Inventory\Policies;

class SupplierPolicy extends VendorScopedPolicy
{
    protected function adminViewPermission(): string
    {
        return 'inventory.suppliers.view';
    }

    protected function adminManagePermission(): string
    {
        return 'inventory.suppliers.manage';
    }

    protected function vendorPermission(): string
    {
        return 'vendor.inventory.suppliers.manage';
    }
}
