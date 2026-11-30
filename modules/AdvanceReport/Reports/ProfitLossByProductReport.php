<?php

namespace Modules\AdvanceReport\Reports;

use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class ProfitLossByProductReport extends AbstractReportDefinition
{
    public function slug(): string
    {
        return 'profit-loss-by-product';
    }

    public function title(): string
    {
        return __('Profit / Loss by Product');
    }

    public function description(): string
    {
        return __('Units sold, net sales, COGS, and profit margin per product.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'product_name', 'label' => __('Product'), 'type' => 'text'],
            ['key' => 'sku', 'label' => __('SKU'), 'type' => 'text'],
            ['key' => 'qty_sold', 'label' => __('Qty Sold'), 'type' => 'number'],
            ['key' => 'net_sales', 'label' => __('Net Sales'), 'type' => 'money'],
            ['key' => 'cost', 'label' => __('Cost'), 'type' => 'money'],
            ['key' => 'profit', 'label' => __('Profit'), 'type' => 'money'],
            ['key' => 'margin_percent', 'label' => __('Margin %'), 'type' => 'number'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'product_name',
            'series' => [
                ['key' => 'net_sales', 'label' => __('Net Sales')],
                ['key' => 'profit', 'label' => __('Profit')],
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
                DB::raw('SUM(order_items.qty) as qty_sold'),
                DB::raw('SUM(order_items.subtotal - order_items.discount) as net_sales'),
                DB::raw('SUM(order_items.cost_price * order_items.qty) as cost'),
            )
            ->orderByDesc('net_sales')
            ->get();

        $rows = [];
        $totals = ['qty_sold' => 0, 'net_sales' => 0.0, 'cost' => 0.0, 'profit' => 0.0];

        foreach ($items as $item) {
            $netSales = round((float) $item->net_sales, 2);
            $cost = round((float) $item->cost, 2);
            $profit = round($netSales - $cost, 2);
            $margin = $netSales > 0 ? round(($profit / $netSales) * 100, 2) : 0.0;
            $qty = (int) $item->qty_sold;

            $rows[] = [
                'product_id' => $item->product_id ? (int) $item->product_id : null,
                'product_name' => (string) $item->product_name,
                'sku' => (string) ($item->sku ?? '-'),
                'qty_sold' => $qty,
                'net_sales' => $netSales,
                'cost' => $cost,
                'profit' => $profit,
                'margin_percent' => $margin,
            ];

            $totals['qty_sold'] += $qty;
            $totals['net_sales'] = round($totals['net_sales'] + $netSales, 2);
            $totals['cost'] = round($totals['cost'] + $cost, 2);
            $totals['profit'] = round($totals['profit'] + $profit, 2);
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
            'chart' => $this->buildChart($rows, 'product_name', ['net_sales', 'profit']),
        ];
    }
}
