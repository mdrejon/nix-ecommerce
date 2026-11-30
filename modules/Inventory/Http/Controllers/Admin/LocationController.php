<?php

namespace Modules\Inventory\Http\Controllers\Admin;

use Modules\Inventory\Http\Controllers\Shared\BaseLocationController;

class LocationController extends BaseLocationController
{
    protected function isVendorPanel(): bool
    {
        return false;
    }
}
