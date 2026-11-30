<?php

namespace Modules\Report\Http\Controllers\Vendor;

use Modules\Report\Http\Controllers\Shared\BaseReportController;

class ReportController extends BaseReportController
{
    protected function isVendorPanel(): bool
    {
        return true;
    }
}
