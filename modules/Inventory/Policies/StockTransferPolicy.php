<?php

namespace Modules\Inventory\Policies;

class StockTransferPolicy extends VendorScopedPolicy
{
    protected function adminViewPermission(): string
    {
        return 'inventory.transfers.view';
    }

    protected function adminManagePermission(): string
    {
        return 'inventory.transfers.manage';
    }

    protected function vendorPermission(): string
    {
        return 'vendor.inventory.transfers.manage';
    }
}
