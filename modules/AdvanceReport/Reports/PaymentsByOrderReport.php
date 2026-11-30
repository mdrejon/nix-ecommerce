<?php

namespace Modules\AdvanceReport\Reports;

use App\Models\Order;
use App\Models\SubOrder;
use Illuminate\Support\Carbon;

class PaymentsByOrderReport extends AbstractReportDefinition
{
    public function slug(): string
    {
        return 'payments-by-order';
    }

    public function title(): string
    {
        return __('Payments by Order');
    }

    public function description(): string
    {
        return __('Payment method, payment status, and paid totals per order.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Order #'), 'type' => 'text'],
            ['key' => 'date', 'label' => __('Date'), 'type' => 'date'],
            ['key' => 'customer_name', 'label' => __('Customer'), 'type' => 'text'],
            ['key' => 'payment_method', 'label' => __('Method'), 'type' => 'text'],
            ['key' => 'payment_status', 'label' => __('Payment Status'), 'type' => 'text'],
            ['key' => 'grand_total', 'label' => __('Order Total'), 'type' => 'money'],
            ['key' => 'paid_total', 'label' => __('Paid Total'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'number',
            'series' => [
                ['key' => 'paid_total', 'label' => __('Paid Total')],
                ['key' => 'grand_total', 'label' => __('Order Total')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);
        $excluded = $this->excludedOrderStatusIds();
        $search = trim((string) ($filters['search'] ?? ''));

        $rows = [];
        $totalOrder = 0.0;
        $totalPaid = 0.0;

        if ($vendorId !== null) {
            $subs = SubOrder::query()
                ->with('order')
                ->where('vendor_id', $vendorId)
                ->whereNotIn('order_status_id', $excluded)
                ->whereHas('order', function ($q) use ($start, $end, $search): void {
                    $q->whereBetween('placed_at', [$start, $end])
                        ->when($search !== '', fn ($sq) => $sq->where(function ($w) use ($search): void {
                            $w->where('number', 'like', "%{$search}%")
                                ->orWhere('customer_name', 'like', "%{$search}%");
                        }));
                })
                ->latest('id')
                ->get();

            foreach ($subs as $sub) {
                $order = $sub->order;
                if ($order === null) {
                    continue;
                }

                $grand = round((float) $sub->grand_total, 2);
                $paid = $order->payment_status->value === 'paid' ? $grand : 0.0;
                $totalOrder += $grand;
                $totalPaid += $paid;

                $rows[] = [
                    'number' => $sub->number,
                    'date' => Carbon::parse($order->placed_at)->toDateString(),
                    'customer_name' => $order->customer_name,
                    'payment_method' => $order->payment_method ?: '-',
                    'payment_status' => $order->payment_status->value,
                    'grand_total' => $grand,
                    'paid_total' => $paid,
                ];
            }
        } else {
            $orders = Order::query()
                ->whereNotIn('order_status_id', $excluded)
                ->whereBetween('placed_at', [$start, $end])
                ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search): void {
                    $w->where('number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%");
                }))
                ->latest('id')
                ->get();

            foreach ($orders as $order) {
                $grand = round((float) $order->grand_total, 2);
                $paid = round((float) $order->paid_total, 2);
                $totalOrder += $grand;
                $totalPaid += $paid;

                $rows[] = [
                    'number' => $order->number,
                    'date' => Carbon::parse($order->placed_at)->toDateString(),
                    'customer_name' => $order->customer_name,
                    'payment_method' => $order->payment_method ?: '-',
                    'payment_status' => $order->payment_status->value,
                    'grand_total' => $grand,
                    'paid_total' => $paid,
                ];
            }
        }

        return [
            'rows' => $rows,
            'totals' => [
                'orders' => count($rows),
                'grand_total' => round($totalOrder, 2),
                'paid_total' => round($totalPaid, 2),
            ],
            'chart' => $this->buildChart($rows, 'number', ['paid_total', 'grand_total']),
        ];
    }
}
