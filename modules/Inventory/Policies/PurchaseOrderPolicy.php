<?php

namespace Modules\Inventory\Policies;

class PurchaseOrderPolicy extends VendorScopedPolicy
{
    protected function adminViewPermission(): string
    {
        return 'inventory.purchases.view';
    }

    protected function adminManagePermission(): string
    {
        return 'inventory.purchases.manage';
    }

    protected function vendorPermission(): string
    {
        return 'vendor.inventory.purchases.manage';
    }
}
