<?php

namespace Modules\Inventory\Http\Controllers\Admin;

use Modules\Inventory\Http\Controllers\Shared\BaseStockTransferController;

class StockTransferController extends BaseStockTransferController
{
    protected function isVendorPanel(): bool
    {
        return false;
    }
}
