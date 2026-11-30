<?php

namespace Modules\Inventory\Http\Controllers\Vendor;

use Modules\Inventory\Http\Controllers\Shared\BaseTransactionController;

class TransactionController extends BaseTransactionController
{
    protected function isVendorPanel(): bool
    {
        return true;
    }
}
