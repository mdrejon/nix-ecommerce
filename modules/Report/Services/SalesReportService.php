<?php

namespace Modules\Report\Services;

use App\Enums\OrderStatusType;
use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\SubOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportService
{
    /**
     * Build sales summary rows and grand totals for a date range and grouping.
     *
     * @return array{
     *   rows: list<array{period: string, orders: int, items: int, gross: float, discount: float, shipping: float, tax: float, refunds: float, net: float}>,
     *   totals: array{orders: int, items: int, gross: float, discount: float, shipping: float, tax: float, refunds: float, net: float},
     * }
     */
    public function summary(string $from, string $to, string $groupBy = 'day', ?int $vendorId = null): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->endOfDay();

        $excludedStatusIds = OrderStatus::query()
            ->whereIn('type', [OrderStatusType::Cancelled->value, OrderStatusType::Failed->value])
            ->pluck('id')
            ->all();

        $buckets = [];

        $initBucket = static function (string $period) use (&$buckets): void {
            if (! isset($buckets[$period])) {
                $buckets[$period] = [
                    'period' => $period,
                    'orders' => 0,
                    'items' => 0,
                    'gross' => 0.0,
                    'discount' => 0.0,
                    'shipping' => 0.0,
                    'tax' => 0.0,
                    'refunds' => 0.0,
                    'net' => 0.0,
                ];
            }
        };

        if ($vendorId !== null) {
            $subOrders = SubOrder::query()
                ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
                ->where('sub_orders.vendor_id', $vendorId)
                ->whereNotIn('sub_orders.order_status_id', $excludedStatusIds)
                ->whereBetween('orders.placed_at', [$start, $end])
                ->get([
                    'sub_orders.id',
                    'sub_orders.subtotal',
                    'sub_orders.discount_total',
                    'sub_orders.shipping_total',
                    'sub_orders.tax_total',
                    'sub_orders.grand_total',
                    'orders.placed_at',
                ]);

            $subOrderIds = $subOrders->pluck('id')->all();

            foreach ($subOrders as $row) {
                $period = $this->formatPeriod(Carbon::parse($row->placed_at), $groupBy);
                $initBucket($period);

                $buckets[$period]['orders'] += 1;
                $buckets[$period]['gross'] += (float) $row->subtotal;
                $buckets[$period]['discount'] += (float) $row->discount_total;
                $buckets[$period]['shipping'] += (float) $row->shipping_total;
                $buckets[$period]['tax'] += (float) $row->tax_total;
                $buckets[$period]['net'] += (float) $row->grand_total;
            }

            if ($subOrderIds !== []) {
                $items = OrderItem::query()
                    ->join('sub_orders', 'sub_orders.id', '=', 'order_items.sub_order_id')
                    ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
                    ->whereIn('order_items.sub_order_id', $subOrderIds)
                    ->get(['order_items.qty', 'orders.placed_at']);

                foreach ($items as $item) {
                    $period = $this->formatPeriod(Carbon::parse($item->placed_at), $groupBy);
                    $initBucket($period);
                    $buckets[$period]['items'] += (int) $item->qty;
                }

                if (module_enabled('Refund') && Schema::hasTable('refunds')) {
                    $refundRows = DB::table('refunds')
                        ->join('orders', 'orders.id', '=', 'refunds.order_id')
                        ->where('refunds.vendor_id', $vendorId)
                        ->where('refunds.status', RefundStatus::Refunded->value)
                        ->whereBetween('orders.placed_at', [$start, $end])
                        ->get(['refunds.amount', 'orders.placed_at']);

                    foreach ($refundRows as $refund) {
                        $period = $this->formatPeriod(Carbon::parse($refund->placed_at), $groupBy);
                        $initBucket($period);
                        $buckets[$period]['refunds'] += (float) $refund->amount;
                        $buckets[$period]['net'] -= (float) $refund->amount;
                    }
                }
            }
        } else {
            $orders = Order::query()
                ->whereNotIn('order_status_id', $excludedStatusIds)
                ->whereBetween('placed_at', [$start, $end])
                ->get([
                    'id',
                    'subtotal',
                    'discount_total',
                    'shipping_total',
                    'tax_total',
                    'refunded_total',
                    'grand_total',
                    'placed_at',
                ]);

            $orderIds = $orders->pluck('id')->all();

            foreach ($orders as $order) {
                $period = $this->formatPeriod(Carbon::parse($order->placed_at), $groupBy);
                $initBucket($period);

                $refunded = (float) $order->refunded_total;
                $buckets[$period]['orders'] += 1;
                $buckets[$period]['gross'] += (float) $order->subtotal;
                $buckets[$period]['discount'] += (float) $order->discount_total;
                $buckets[$period]['shipping'] += (float) $order->shipping_total;
                $buckets[$period]['tax'] += (float) $order->tax_total;
                $buckets[$period]['refunds'] += $refunded;
                $buckets[$period]['net'] += ((float) $order->grand_total - $refunded);
            }

            if ($orderIds !== []) {
                $items = OrderItem::query()
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->whereIn('order_items.order_id', $orderIds)
                    ->get(['order_items.qty', 'orders.placed_at']);

                foreach ($items as $item) {
                    $period = $this->formatPeriod(Carbon::parse($item->placed_at), $groupBy);
                    $initBucket($period);
                    $buckets[$period]['items'] += (int) $item->qty;
                }
            }
        }

        ksort($buckets);

        $rows = [];
        $totals = [
            'orders' => 0,
            'items' => 0,
            'gross' => 0.0,
            'discount' => 0.0,
            'shipping' => 0.0,
            'tax' => 0.0,
            'refunds' => 0.0,
            'net' => 0.0,
        ];

        foreach ($buckets as $bucket) {
            $row = [
                'period' => $bucket['period'],
                'orders' => (int) $bucket['orders'],
                'items' => (int) $bucket['items'],
                'gross' => round((float) $bucket['gross'], 2),
                'discount' => round((float) $bucket['discount'], 2),
                'shipping' => round((float) $bucket['shipping'], 2),
                'tax' => round((float) $bucket['tax'], 2),
                'refunds' => round((float) $bucket['refunds'], 2),
                'net' => round((float) $bucket['net'], 2),
            ];
            $rows[] = $row;

            $totals['orders'] += $row['orders'];
            $totals['items'] += $row['items'];
            $totals['gross'] = round($totals['gross'] + $row['gross'], 2);
            $totals['discount'] = round($totals['discount'] + $row['discount'], 2);
            $totals['shipping'] = round($totals['shipping'] + $row['shipping'], 2);
            $totals['tax'] = round($totals['tax'] + $row['tax'], 2);
            $totals['refunds'] = round($totals['refunds'] + $row['refunds'], 2);
            $totals['net'] = round($totals['net'] + $row['net'], 2);
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    public function exportCsv(string $from, string $to, string $groupBy = 'day', ?int $vendorId = null): StreamedResponse
    {
        $report = $this->summary($from, $to, $groupBy, $vendorId);
        $filename = sprintf('sales-report-%s-to-%s.csv', $from, $to);

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Period', 'Orders', 'Items', 'Gross', 'Discount', 'Shipping', 'Tax', 'Refunds', 'Net']);

            foreach ($report['rows'] as $row) {
                fputcsv($handle, [
                    $row['period'],
                    $row['orders'],
                    $row['items'],
                    number_format($row['gross'], 2, '.', ''),
                    number_format($row['discount'], 2, '.', ''),
                    number_format($row['shipping'], 2, '.', ''),
                    number_format($row['tax'], 2, '.', ''),
                    number_format($row['refunds'], 2, '.', ''),
                    number_format($row['net'], 2, '.', ''),
                ]);
            }

            $totals = $report['totals'];
            fputcsv($handle, [
                'Total',
                $totals['orders'],
                $totals['items'],
                number_format($totals['gross'], 2, '.', ''),
                number_format($totals['discount'], 2, '.', ''),
                number_format($totals['shipping'], 2, '.', ''),
                number_format($totals['tax'], 2, '.', ''),
                number_format($totals['refunds'], 2, '.', ''),
                number_format($totals['net'], 2, '.', ''),
            ]);

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function formatPeriod(Carbon $date, string $groupBy): string
    {
        return match ($groupBy) {
            'week' => $date->format('o-\WW'),
            'month' => $date->format('Y-m'),
            default => $date->format('Y-m-d'),
        };
    }
}
