<?php

namespace Modules\AdvanceReport\Reports;

use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\SubOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfitLossByOrderReport extends AbstractReportDefinition
{
    public function slug(): string
    {
        return 'profit-loss-by-order';
    }

    public function title(): string
    {
        return __('Profit / Loss by Order');
    }

    public function description(): string
    {
        return __('Revenue, cost of goods, refunds, and profit margin per order.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'number', 'label' => __('Order #'), 'type' => 'text'],
            ['key' => 'date', 'label' => __('Date'), 'type' => 'date'],
            ['key' => 'gross', 'label' => __('Gross'), 'type' => 'money'],
            ['key' => 'discount', 'label' => __('Discount'), 'type' => 'money'],
            ['key' => 'refunds', 'label' => __('Refunds'), 'type' => 'money'],
            ['key' => 'cost', 'label' => __('Cost'), 'type' => 'money'],
            ['key' => 'profit', 'label' => __('Profit'), 'type' => 'money'],
            ['key' => 'margin_percent', 'label' => __('Margin %'), 'type' => 'number'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'number',
            'series' => [
                ['key' => 'gross', 'label' => __('Gross')],
                ['key' => 'profit', 'label' => __('Profit')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);
        $excluded = $this->excludedOrderStatusIds();
        $search = trim((string) ($filters['search'] ?? ''));

        $rows = [];
        $totals = ['gross' => 0.0, 'discount' => 0.0, 'refunds' => 0.0, 'cost' => 0.0, 'profit' => 0.0];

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

            $refundsBySub = [];
            if ($subs->isNotEmpty() && module_enabled('Refund') && Schema::hasTable('refunds')) {
                $refundsBySub = DB::table('refunds')
                    ->whereIn('sub_order_id', $subs->pluck('id')->all())
                    ->where('status', RefundStatus::Refunded->value)
                    ->groupBy('sub_order_id')
                    ->selectRaw('sub_order_id, SUM(amount) as total_refund')
                    ->pluck('total_refund', 'sub_order_id')
                    ->all();
            }

            foreach ($subs as $sub) {
                $gross = round((float) $sub->subtotal, 2);
                $discount = round((float) $sub->discount_total, 2);
                $refunds = round((float) ($refundsBySub[$sub->id] ?? 0), 2);
                $cost = round((float) $sub->items->sum(fn ($item): float => (float) $item->cost_price * (int) $item->qty), 2);
                $netSales = $gross - $discount - $refunds;
                $profit = round($netSales - $cost, 2);
                $margin = $netSales > 0 ? round(($profit / $netSales) * 100, 2) : 0.0;

                $rows[] = [
                    'number' => $sub->number,
                    'date' => $sub->order ? Carbon::parse($sub->order->placed_at)->toDateString() : '',
                    'gross' => $gross,
                    'discount' => $discount,
                    'refunds' => $refunds,
                    'cost' => $cost,
                    'profit' => $profit,
                    'margin_percent' => $margin,
                ];

                $totals['gross'] += $gross;
                $totals['discount'] += $discount;
                $totals['refunds'] += $refunds;
                $totals['cost'] += $cost;
                $totals['profit'] += $profit;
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
                $gross = round((float) $order->subtotal, 2);
                $discount = round((float) $order->discount_total, 2);
                $refunds = round((float) $order->refunded_total, 2);
                $cost = round((float) $order->items->sum(fn ($item): float => (float) $item->cost_price * (int) $item->qty), 2);
                $netSales = $gross - $discount - $refunds;
                $profit = round($netSales - $cost, 2);
                $margin = $netSales > 0 ? round(($profit / $netSales) * 100, 2) : 0.0;

                $rows[] = [
                    'number' => $order->number,
                    'date' => Carbon::parse($order->placed_at)->toDateString(),
                    'gross' => $gross,
                    'discount' => $discount,
                    'refunds' => $refunds,
                    'cost' => $cost,
                    'profit' => $profit,
                    'margin_percent' => $margin,
                ];

                $totals['gross'] += $gross;
                $totals['discount'] += $discount;
                $totals['refunds'] += $refunds;
                $totals['cost'] += $cost;
                $totals['profit'] += $profit;
            }
        }

        return [
            'rows' => $rows,
            'totals' => array_map(fn (float $v): float => round($v, 2), $totals),
            'chart' => $this->buildChart($rows, 'number', ['gross', 'profit']),
        ];
    }
}
