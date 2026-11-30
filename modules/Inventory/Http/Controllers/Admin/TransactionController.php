<?php

namespace Modules\Inventory\Http\Controllers\Admin;

use Modules\Inventory\Http\Controllers\Shared\BaseTransactionController;

class TransactionController extends BaseTransactionController
{
    protected function isVendorPanel(): bool
    {
        return false;
    }
}
