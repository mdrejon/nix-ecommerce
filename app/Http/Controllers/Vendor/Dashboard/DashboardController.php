<?php

namespace App\Http\Controllers\Vendor\Dashboard;

use App\Http\Controllers\Panel\AbstractDashboardController;
use Illuminate\Http\Request;

class DashboardController extends AbstractDashboardController
{
    protected function panelName(): string
    {
        return 'vendor';
    }

    protected function pageComponent(): string
    {
        return 'Vendor/Dashboard';
    }

    protected function resolveVendorId(Request $request): ?int
    {
        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        return (int) $vendor->id;
    }
}
