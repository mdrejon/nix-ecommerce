<?php

namespace Modules\AdvanceReport\Reports;

use Modules\AdvanceReport\Models\DailySalesStat;
use Modules\AdvanceReport\Services\DailyStatsService;

class TotalSalesOverTimeReport extends AbstractReportDefinition
{
    public function __construct(protected DailyStatsService $statsService) {}

    public function slug(): string
    {
        return 'total-sales-over-time';
    }

    public function title(): string
    {
        return __('Total Sales Over Time');
    }

    public function description(): string
    {
        return __('Daily sales totals including orders, items, gross, discount, tax, shipping, refunds, and net.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'date', 'label' => __('Date'), 'type' => 'date'],
            ['key' => 'orders_count', 'label' => __('Orders'), 'type' => 'number'],
            ['key' => 'items_sold', 'label' => __('Items'), 'type' => 'number'],
            ['key' => 'gross', 'label' => __('Gross'), 'type' => 'money'],
            ['key' => 'discount', 'label' => __('Discount'), 'type' => 'money'],
            ['key' => 'tax', 'label' => __('Tax'), 'type' => 'money'],
            ['key' => 'shipping', 'label' => __('Shipping'), 'type' => 'money'],
            ['key' => 'refunds', 'label' => __('Refunds'), 'type' => 'money'],
            ['key' => 'net', 'label' => __('Net'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'line',
            'labelKey' => 'date',
            'series' => [
                ['key' => 'gross', 'label' => __('Gross')],
                ['key' => 'net', 'label' => __('Net')],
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
            'tax' => round((float) $row->tax, 2),
            'shipping' => round((float) $row->shipping, 2),
            'refunds' => round((float) $row->refunds, 2),
            'net' => round((float) $row->net, 2),
        ])->all();

        return [
            'rows' => $rows,
            'totals' => [
                'orders_count' => (int) $stats->sum('orders_count'),
                'items_sold' => (int) $stats->sum('items_sold'),
                'gross' => round((float) $stats->sum('gross'), 2),
                'discount' => round((float) $stats->sum('discount'), 2),
                'tax' => round((float) $stats->sum('tax'), 2),
                'shipping' => round((float) $stats->sum('shipping'), 2),
                'refunds' => round((float) $stats->sum('refunds'), 2),
                'net' => round((float) $stats->sum('net'), 2),
            ],
            'chart' => $this->buildChart($rows, 'date', ['gross', 'net']),
        ];
    }
}
