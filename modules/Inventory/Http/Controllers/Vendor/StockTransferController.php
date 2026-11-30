<?php

namespace Modules\Inventory\Http\Controllers\Vendor;

use Modules\Inventory\Http\Controllers\Shared\BaseStockTransferController;

class StockTransferController extends BaseStockTransferController
{
    protected function isVendorPanel(): bool
    {
        return true;
    }
}
