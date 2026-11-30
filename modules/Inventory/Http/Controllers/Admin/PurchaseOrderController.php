<?php

namespace Modules\Inventory\Http\Controllers\Admin;

use Modules\Inventory\Http\Controllers\Shared\BasePurchaseOrderController;

class PurchaseOrderController extends BasePurchaseOrderController
{
    protected function isVendorPanel(): bool
    {
        return false;
    }
}
