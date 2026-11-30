<?php

namespace Modules\Inventory\Http\Controllers\Vendor;

use Modules\Inventory\Http\Controllers\Shared\BaseSupplierController;

class SupplierController extends BaseSupplierController
{
    protected function isVendorPanel(): bool
    {
        return true;
    }
}
