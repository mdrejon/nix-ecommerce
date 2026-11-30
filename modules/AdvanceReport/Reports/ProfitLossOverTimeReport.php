<?php

namespace Modules\AdvanceReport\Reports;

use Modules\AdvanceReport\Models\DailySalesStat;
use Modules\AdvanceReport\Services\DailyStatsService;

class ProfitLossOverTimeReport extends AbstractReportDefinition
{
    public function __construct(protected DailyStatsService $statsService) {}

    public function slug(): string
    {
        return 'profit-loss-over-time';
    }

    public function title(): string
    {
        return __('Profit / Loss Over Time');
    }

    public function description(): string
    {
        return __('Daily revenue, COGS, refunds, and profit from daily_sales_stats.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'date', 'label' => __('Date'), 'type' => 'date'],
            ['key' => 'orders_count', 'label' => __('Orders'), 'type' => 'number'],
            ['key' => 'items_sold', 'label' => __('Items'), 'type' => 'number'],
            ['key' => 'gross', 'label' => __('Gross'), 'type' => 'money'],
            ['key' => 'discount', 'label' => __('Discount'), 'type' => 'money'],
            ['key' => 'refunds', 'label' => __('Refunds'), 'type' => 'money'],
            ['key' => 'cost', 'label' => __('Cost'), 'type' => 'money'],
            ['key' => 'net', 'label' => __('Net'), 'type' => 'money'],
            ['key' => 'profit', 'label' => __('Profit'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'line',
            'labelKey' => 'date',
            'series' => [
                ['key' => 'net', 'label' => __('Net Sales')],
                ['key' => 'profit', 'label' => __('Profit')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);

        $stats = DailySalesStat::query()
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->when($vendorId === null, fn ($q) => $q->whereNull('vendor_id'), fn ($q) => $q->where('vendor_id', $vendorId))
            ->orderBy('date')
            ->get();

        if ($stats->isEmpty()) {
            $this->statsService->rebuildRange($start->toDateString(), $end->toDateString());
            $stats = DailySalesStat::query()
                ->whereDate('date', '>=', $start->toDateString())
                ->whereDate('date', '<=', $end->toDateString())
                ->when($vendorId === null, fn ($q) => $q->whereNull('vendor_id'), fn ($q) => $q->where('vendor_id', $vendorId))
                ->orderBy('date')
                ->get();
        }

        $rows = $stats->map(fn (DailySalesStat $row): array => [
            'date' => $row->date->toDateString(),
            'orders_count' => (int) $row->orders_count,
            'items_sold' => (int) $row->items_sold,
            'gross' => round((float) $row->gross, 2),
            'discount' => round((float) $row->discount, 2),
            'refunds' => round((float) $row->refunds, 2),
            'cost' => round((float) $row->cost, 2),
            'net' => round((float) $row->net, 2),
            'profit' => round((float) $row->profit, 2),
        ])->all();

        $totals = [
            'orders_count' => (int) $stats->sum('orders_count'),
            'items_sold' => (int) $stats->sum('items_sold'),
            'gross' => round((float) $stats->sum('gross'), 2),
            'discount' => round((float) $stats->sum('discount'), 2),
            'refunds' => round((float) $stats->sum('refunds'), 2),
            'cost' => round((float) $stats->sum('cost'), 2),
            'net' => round((float) $stats->sum('net'), 2),
            'profit' => round((float) $stats->sum('profit'), 2),
        ];

        return [
            'rows' => $rows,
            'totals' => $totals,
            'chart' => $this->buildChart($rows, 'date', ['net', 'profit']),
        ];
    }
}
