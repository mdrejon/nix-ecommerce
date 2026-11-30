<?php

namespace Modules\AdvanceReport\Reports;

use App\Models\Order;
use App\Models\SubOrder;

class SalesByCustomerNameReport extends AbstractReportDefinition
{
    public function slug(): string
    {
        return 'sales-by-customer-name';
    }

    public function title(): string
    {
        return __('Sales by Customer Name');
    }

    public function description(): string
    {
        return __('Orders, units, and net spend grouped by customer.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'customer_name', 'label' => __('Customer'), 'type' => 'text'],
            ['key' => 'customer_email', 'label' => __('Email'), 'type' => 'text'],
            ['key' => 'orders_count', 'label' => __('Orders'), 'type' => 'number'],
            ['key' => 'items_sold', 'label' => __('Items'), 'type' => 'number'],
            ['key' => 'gross', 'label' => __('Gross'), 'type' => 'money'],
            ['key' => 'discount', 'label' => __('Discount'), 'type' => 'money'],
            ['key' => 'net', 'label' => __('Net Total'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'customer_name',
            'series' => [
                ['key' => 'net', 'label' => __('Net Total')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);
        $excluded = $this->excludedOrderStatusIds();
        $search = trim((string) ($filters['search'] ?? ''));

        $customers = [];

        if ($vendorId !== null) {
            $subs = SubOrder::query()
                ->with(['order', 'items'])
                ->where('vendor_id', $vendorId)
                ->whereNotIn('order_status_id', $excluded)
                ->whereHas('order', function ($q) use ($start, $end, $search): void {
                    $q->whereBetween('placed_at', [$start, $end])
                        ->when($search !== '', fn ($sq) => $sq->where(function ($w) use ($search): void {
                            $w->where('customer_name', 'like', "%{$search}%")
                                ->orWhere('customer_email', 'like', "%{$search}%");
                        }));
                })
                ->get();

            foreach ($subs as $sub) {
                $order = $sub->order;
                if ($order === null) {
                    continue;
                }

                $key = mb_strtolower((string) ($order->customer_email ?: $order->customer_name));
                if (! isset($customers[$key])) {
                    $customers[$key] = [
                        'customer_name' => $order->customer_name,
                        'customer_email' => (string) ($order->customer_email ?? '-'),
                        'orders_count' => 0,
                        'items_sold' => 0,
                        'gross' => 0.0,
                        'discount' => 0.0,
                        'net' => 0.0,
                    ];
                }

                $customers[$key]['orders_count'] += 1;
                $customers[$key]['items_sold'] += (int) $sub->items->sum('qty');
                $customers[$key]['gross'] += (float) $sub->subtotal;
                $customers[$key]['discount'] += (float) $sub->discount_total;
                $customers[$key]['net'] += (float) $sub->grand_total;
            }
        } else {
            $orders = Order::query()
                ->with('items')
                ->whereNotIn('order_status_id', $excluded)
                ->whereBetween('placed_at', [$start, $end])
                ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search): void {
                    $w->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%");
                }))
                ->get();

            foreach ($orders as $order) {
                $key = mb_strtolower((string) ($order->customer_email ?: $order->customer_name));
                if (! isset($customers[$key])) {
                    $customers[$key] = [
                        'customer_name' => $order->customer_name,
                        'customer_email' => (string) ($order->customer_email ?? '-'),
                        'orders_count' => 0,
                        'items_sold' => 0,
                        'gross' => 0.0,
                        'discount' => 0.0,
                        'net' => 0.0,
                    ];
                }

                $customers[$key]['orders_count'] += 1;
                $customers[$key]['items_sold'] += (int) $order->items->sum('qty');
                $customers[$key]['gross'] += (float) $order->subtotal;
                $customers[$key]['discount'] += (float) $order->discount_total;
                $customers[$key]['net'] += ((float) $order->grand_total - (float) $order->refunded_total);
            }
        }

        usort($customers, fn (array $a, array $b): int => $b['net'] <=> $a['net']);

        $rows = array_values(array_map(fn (array $c): array => [
            'customer_name' => $c['customer_name'],
            'customer_email' => $c['customer_email'],
            'orders_count' => $c['orders_count'],
            'items_sold' => $c['items_sold'],
            'gross' => round($c['gross'], 2),
            'discount' => round($c['discount'], 2),
            'net' => round($c['net'], 2),
        ], $customers));

        return [
            'rows' => $rows,
            'totals' => [
                'orders_count' => (int) array_sum(array_column($rows, 'orders_count')),
                'items_sold' => (int) array_sum(array_column($rows, 'items_sold')),
                'gross' => round((float) array_sum(array_column($rows, 'gross')), 2),
                'discount' => round((float) array_sum(array_column($rows, 'discount')), 2),
                'net' => round((float) array_sum(array_column($rows, 'net')), 2),
            ],
            'chart' => $this->buildChart($rows, 'customer_name', ['net']),
        ];
    }
}
