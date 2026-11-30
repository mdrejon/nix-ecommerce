<?php

namespace Modules\AdvanceReport\Http\Controllers\Admin;

use Modules\AdvanceReport\Http\Controllers\Shared\BaseAdvanceReportController;

class AdvanceReportController extends BaseAdvanceReportController
{
    protected function isVendorPanel(): bool
    {
        return false;
    }
}
