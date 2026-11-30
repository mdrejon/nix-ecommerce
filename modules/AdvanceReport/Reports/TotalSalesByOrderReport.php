<?php

namespace Modules\AdvanceReport\Reports;

use App\Models\Order;
use App\Models\SubOrder;
use Illuminate\Support\Carbon;

class TotalSalesByOrderReport extends AbstractReportDefinition
{
    public function slug(): string
    {
        return 'total-sales-by-order';
    }

    public function title(): string
    {
        return __('Total Sales by Order');
    }

    public function description(): string
    {
        return __('Detailed order-level sales breakdown.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Order #'), 'type' => 'text'],
            ['key' => 'date', 'label' => __('Date'), 'type' => 'date'],
            ['key' => 'customer_name', 'label' => __('Customer'), 'type' => 'text'],
            ['key' => 'items_count', 'label' => __('Items'), 'type' => 'number'],
            ['key' => 'subtotal', 'label' => __('Subtotal'), 'type' => 'money'],
            ['key' => 'discount', 'label' => __('Discount'), 'type' => 'money'],
            ['key' => 'shipping', 'label' => __('Shipping'), 'type' => 'money'],
            ['key' => 'tax', 'label' => __('Tax'), 'type' => 'money'],
            ['key' => 'grand_total', 'label' => __('Grand Total'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'number',
            'series' => [
                ['key' => 'grand_total', 'label' => __('Grand Total')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);
        $excluded = $this->excludedOrderStatusIds();
        $search = trim((string) ($filters['search'] ?? ''));

        $rows = [];
        $totals = ['items_count' => 0, 'subtotal' => 0.0, 'discount' => 0.0, 'shipping' => 0.0, 'tax' => 0.0, 'grand_total' => 0.0];

        if ($vendorId !== null) {
            $subs = SubOrder::query()
                ->with(['order', 'items'])
                ->where('vendor_id', $vendorId)
                ->whereNotIn('order_status_id', $excluded)
                ->whereHas('order', function ($q) use ($start, $end, $search): void {
                    $q->whereBetween('placed_at', [$start, $end])
                        ->when($search !== '', fn ($sq) => $sq->where('number', 'like', "%{$search}%"));
                })
                ->latest('id')
                ->get();

            foreach ($subs as $sub) {
                $qty = (int) $sub->items->sum('qty');
                $row = [
                    'number' => $sub->number,
                    'date' => $sub->order ? Carbon::parse($sub->order->placed_at)->toDateString() : '',
                    'customer_name' => $sub->order?->customer_name ?? __('Guest'),
                    'items_count' => $qty,
                    'subtotal' => round((float) $sub->subtotal, 2),
                    'discount' => round((float) $sub->discount_total, 2),
                    'shipping' => round((float) $sub->shipping_total, 2),
                    'tax' => round((float) $sub->tax_total, 2),
                    'grand_total' => round((float) $sub->grand_total, 2),
                ];
                $rows[] = $row;

                $totals['items_count'] += $qty;
                $totals['subtotal'] += $row['subtotal'];
                $totals['discount'] += $row['discount'];
                $totals['shipping'] += $row['shipping'];
                $totals['tax'] += $row['tax'];
                $totals['grand_total'] += $row['grand_total'];
            }
        } else {
            $orders = Order::query()
                ->with('items')
                ->whereNotIn('order_status_id', $excluded)
                ->whereBetween('placed_at', [$start, $end])
                ->when($search !== '', fn ($q) => $q->where('number', 'like', "%{$search}%"))
                ->latest('id')
                ->get();

            foreach ($orders as $order) {
                $qty = (int) $order->items->sum('qty');
                $row = [
                    'number' => $order->number,
                    'date' => Carbon::parse($order->placed_at)->toDateString(),
                    'customer_name' => $order->customer_name,
                    'items_count' => $qty,
                    'subtotal' => round((float) $order->subtotal, 2),
                    'discount' => round((float) $order->discount_total, 2),
                    'shipping' => round((float) $order->shipping_total, 2),
                    'tax' => round((float) $order->tax_total, 2),
                    'grand_total' => round((float) $order->grand_total, 2),
                ];
                $rows[] = $row;

                $totals['items_count'] += $qty;
                $totals['subtotal'] += $row['subtotal'];
                $totals['discount'] += $row['discount'];
                $totals['shipping'] += $row['shipping'];
                $totals['tax'] += $row['tax'];
                $totals['grand_total'] += $row['grand_total'];
            }
        }

        return [
            'rows' => $rows,
            'totals' => [
                'orders_count' => count($rows),
                'items_count' => $totals['items_count'],
                'subtotal' => round($totals['subtotal'], 2),
                'discount' => round($totals['discount'], 2),
                'shipping' => round($totals['shipping'], 2),
                'tax' => round($totals['tax'], 2),
                'grand_total' => round($totals['grand_total'], 2),
            ],
            'chart' => $this->buildChart($rows, 'number', ['grand_total']),
        ];
    }
}
