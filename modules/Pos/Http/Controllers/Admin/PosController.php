<?php

namespace Modules\Pos\Http\Controllers\Admin;

use Modules\Pos\Http\Controllers\Shared\BasePosController;

class PosController extends BasePosController
{
    protected function isVendorPanel(): bool
    {
        return false;
    }
}
