<?php

namespace Modules\AdvanceReport\Reports;

use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class TotalSalesByProductReport extends AbstractReportDefinition
{
    public function slug(): string
    {
        return 'total-sales-by-product';
    }

    public function title(): string
    {
        return __('Total Sales by Product');
    }

    public function description(): string
    {
        return __('Product-level units sold, gross, discount, tax, and total sales.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'product_name', 'label' => __('Product'), 'type' => 'text'],
            ['key' => 'sku', 'label' => __('SKU'), 'type' => 'text'],
            ['key' => 'orders_count', 'label' => __('Orders'), 'type' => 'number'],
            ['key' => 'qty_sold', 'label' => __('Qty Sold'), 'type' => 'number'],
            ['key' => 'gross', 'label' => __('Gross'), 'type' => 'money'],
            ['key' => 'discount', 'label' => __('Discount'), 'type' => 'money'],
            ['key' => 'tax', 'label' => __('Tax'), 'type' => 'money'],
            ['key' => 'total', 'label' => __('Total'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'product_name',
            'series' => [
                ['key' => 'total', 'label' => __('Total Sales')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);
        $excluded = $this->excludedOrderStatusIds();
        $search = trim((string) ($filters['search'] ?? ''));

        $items = OrderItem::query()
            ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('sub_orders.order_status_id', $excluded)
            ->whereBetween('orders.placed_at', [$start, $end])
            ->when($vendorId !== null, fn ($q) => $q->where('order_items.vendor_id', $vendorId))
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search): void {
                $w->where('order_items.product_name', 'like', "%{$search}%")
                    ->orWhere('order_items.sku', 'like', "%{$search}%");
            }))
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.sku')
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                'order_items.sku',
                DB::raw('COUNT(DISTINCT order_items.order_id) as orders_count'),
                DB::raw('SUM(order_items.qty) as qty_sold'),
                DB::raw('SUM(order_items.subtotal) as gross'),
                DB::raw('SUM(order_items.discount) as discount'),
                DB::raw('SUM(order_items.tax) as tax'),
                DB::raw('SUM(order_items.total) as total'),
            )
            ->orderByDesc('total')
            ->get();

        $rows = [];
        $totals = ['qty_sold' => 0, 'gross' => 0.0, 'discount' => 0.0, 'tax' => 0.0, 'total' => 0.0];

        foreach ($items as $item) {
            $row = [
                'product_id' => $item->product_id ? (int) $item->product_id : null,
                'product_name' => (string) $item->product_name,
                'sku' => (string) ($item->sku ?? '-'),
                'orders_count' => (int) $item->orders_count,
                'qty_sold' => (int) $item->qty_sold,
                'gross' => round((float) $item->gross, 2),
                'discount' => round((float) $item->discount, 2),
                'tax' => round((float) $item->tax, 2),
                'total' => round((float) $item->total, 2),
            ];
            $rows[] = $row;

            $totals['qty_sold'] += $row['qty_sold'];
            $totals['gross'] += $row['gross'];
            $totals['discount'] += $row['discount'];
            $totals['tax'] += $row['tax'];
            $totals['total'] += $row['total'];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'qty_sold' => $totals['qty_sold'],
                'gross' => round($totals['gross'], 2),
                'discount' => round($totals['discount'], 2),
                'tax' => round($totals['tax'], 2),
                'total' => round($totals['total'], 2),
            ],
            'chart' => $this->buildChart($rows, 'product_name', ['total']),
        ];
    }
}
