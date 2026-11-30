<?php

namespace Modules\Report\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Modules\Report\Services\SalesReportService;

class ReportServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SalesReportService::class);
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'reports',
            'label' => 'Reports',
            'icon' => 'fas fa-chart-bar',
            'route' => 'admin.reports.index',
            'active' => 'admin.reports.*',
            'permission' => 'reports.view',
            'order' => 145,
        ]);

        $menu->add('vendor', [
            'key' => 'reports',
            'label' => 'Reports',
            'icon' => 'fas fa-chart-bar',
            'route' => 'vendor.reports.index',
            'active' => 'vendor.reports.*',
            'permission' => 'vendor.reports.view',
            'order' => 165,
        ]);
    }
}
