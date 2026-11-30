<?php

namespace Modules\AdvanceReport\Providers;

use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Events\Payments\PaymentSucceeded;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Modules\AdvanceReport\Console\Commands\RebuildDailyStatsCommand;
use Modules\AdvanceReport\Listeners\SyncDailyStatsOnOrderEvents;
use Modules\AdvanceReport\Reports\PaymentsByOrderReport;
use Modules\AdvanceReport\Reports\PosStaffDailySalesTotalReport;
use Modules\AdvanceReport\Reports\PosStaffSalesTotalReport;
use Modules\AdvanceReport\Reports\ProfitLossByOrderReport;
use Modules\AdvanceReport\Reports\ProfitLossByProductReport;
use Modules\AdvanceReport\Reports\ProfitLossOverTimeReport;
use Modules\AdvanceReport\Reports\PurchaseOrdersOverTimeReport;
use Modules\AdvanceReport\Reports\SalesByCustomerNameReport;
use Modules\AdvanceReport\Reports\TotalSalesByOrderReport;
use Modules\AdvanceReport\Reports\TotalSalesByProductReport;
use Modules\AdvanceReport\Reports\TotalSalesOverTimeReport;
use Modules\AdvanceReport\Services\DailyStatsService;
use Modules\AdvanceReport\Services\ReportRegistry;

class AdvanceReportServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DailyStatsService::class);
        $this->app->singleton(ReportRegistry::class, function ($app): ReportRegistry {
            $registry = new ReportRegistry;

            $definitions = [
                PaymentsByOrderReport::class,
                PosStaffDailySalesTotalReport::class,
                PosStaffSalesTotalReport::class,
                ProfitLossByOrderReport::class,
                ProfitLossByProductReport::class,
                ProfitLossOverTimeReport::class,
                PurchaseOrdersOverTimeReport::class,
                SalesByCustomerNameReport::class,
                TotalSalesByOrderReport::class,
                TotalSalesByProductReport::class,
                TotalSalesOverTimeReport::class,
            ];

            foreach ($definitions as $class) {
                $registry->register($app->make($class));
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        $this->commands([
            RebuildDailyStatsCommand::class,
        ]);

        Event::listen(OrderPlaced::class, SyncDailyStatsOnOrderEvents::class);
        Event::listen(OrderStatusChanged::class, SyncDailyStatsOnOrderEvents::class);
        Event::listen(PaymentSucceeded::class, SyncDailyStatsOnOrderEvents::class);

        $this->app->booted(function (): void {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command('reports:rebuild --from='.now()->subDays(2)->toDateString().' --to='.now()->toDateString())
                ->dailyAt('02:30');
        });

        parent::boot();
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'advance_reports',
            'label' => 'Advance Reports',
            'icon' => 'fas fa-chart-line',
            'route' => 'admin.advance-reports.index',
            'active' => 'admin.advance-reports.*',
            'permission' => 'reports.view',
            'order' => 146,
        ]);

        $menu->add('vendor', [
            'key' => 'advance_reports',
            'label' => 'Advance Reports',
            'icon' => 'fas fa-chart-line',
            'route' => 'vendor.advance-reports.index',
            'active' => 'vendor.advance-reports.*',
            'permission' => 'vendor.reports.view',
            'order' => 166,
        ]);
    }
}
