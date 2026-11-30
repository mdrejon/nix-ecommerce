<?php

namespace Modules\Inventory\Http\Controllers\Admin;

use Modules\Inventory\Http\Controllers\Shared\BaseSupplierController;

class SupplierController extends BaseSupplierController
{
    protected function isVendorPanel(): bool
    {
        return false;
    }
}
