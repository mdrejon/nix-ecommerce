<?php

namespace App\Http\Controllers\Admin\Dashboard;

use App\Http\Controllers\Panel\AbstractDashboardController;

class DashboardController extends AbstractDashboardController
{
    protected function panelName(): string
    {
        return 'admin';
    }

    protected function pageComponent(): string
    {
        return 'Admin/Dashboard';
    }
}
