<?php

namespace Modules\Inventory\Http\Controllers\Vendor;

use Modules\Inventory\Http\Controllers\Shared\BaseStockController;

class StockController extends BaseStockController
{
    protected function isVendorPanel(): bool
    {
        return true;
    }
}
