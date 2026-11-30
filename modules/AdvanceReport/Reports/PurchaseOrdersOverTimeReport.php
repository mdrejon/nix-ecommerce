<?php

namespace Modules\AdvanceReport\Reports;

use App\Enums\PurchaseStatus;
use Illuminate\Support\Carbon;
use Modules\Inventory\Models\PurchaseOrder;

class PurchaseOrdersOverTimeReport extends AbstractReportDefinition
{
    public function requiresModule(): ?string
    {
        return 'Inventory';
    }

    public function slug(): string
    {
        return 'purchase-orders-over-time';
    }

    public function title(): string
    {
        return __('Purchase Orders Over Time');
    }

    public function description(): string
    {
        return __('Supplier purchase order counts and spend grouped by purchase date.');
    }

    public function columns(): array
    {
        return [
            ['key' => 'date', 'label' => __('Purchase Date'), 'type' => 'date'],
            ['key' => 'orders_count', 'label' => __('PO Count'), 'type' => 'number'],
            ['key' => 'items_qty', 'label' => __('Ordered Qty'), 'type' => 'number'],
            ['key' => 'received_qty', 'label' => __('Received Qty'), 'type' => 'number'],
            ['key' => 'subtotal', 'label' => __('Subtotal'), 'type' => 'money'],
            ['key' => 'tax_total', 'label' => __('Tax'), 'type' => 'money'],
            ['key' => 'shipping_amount', 'label' => __('Shipping'), 'type' => 'money'],
            ['key' => 'grand_total', 'label' => __('Grand Total'), 'type' => 'money'],
        ];
    }

    public function chartConfig(): array
    {
        return [
            'type' => 'bar',
            'labelKey' => 'date',
            'series' => [
                ['key' => 'grand_total', 'label' => __('Grand Total')],
            ],
        ];
    }

    public function query(array $filters, ?int $vendorId = null): array
    {
        [$start, $end] = $this->dateRange($filters);

        $orders = PurchaseOrder::query()
            ->with('items')
            ->where('status', '!=', PurchaseStatus::Cancelled->value)
            ->whereDate('purchase_date', '>=', $start->toDateString())
            ->whereDate('purchase_date', '<=', $end->toDateString())
            ->when($vendorId !== null, fn ($q) => $q->where('vendor_id', $vendorId))
            ->orderBy('purchase_date')
            ->get();

        $buckets = [];

        foreach ($orders as $po) {
            $date = Carbon::parse($po->purchase_date)->toDateString();
            if (! isset($buckets[$date])) {
                $buckets[$date] = [
                    'date' => $date,
                    'orders_count' => 0,
                    'items_qty' => 0,
                    'received_qty' => 0,
                    'subtotal' => 0.0,
                    'tax_total' => 0.0,
                    'shipping_amount' => 0.0,
                    'grand_total' => 0.0,
                ];
            }

            $buckets[$date]['orders_count'] += 1;
            $buckets[$date]['items_qty'] += (int) $po->items->sum('qty');
            $buckets[$date]['received_qty'] += (int) $po->items->sum('received_qty');
            $buckets[$date]['subtotal'] += (float) $po->subtotal;
            $buckets[$date]['tax_total'] += (float) $po->tax_total;
            $buckets[$date]['shipping_amount'] += (float) $po->shipping_amount;
            $buckets[$date]['grand_total'] += (float) $po->grand_total;
        }

        $rows = array_values(array_map(fn (array $b): array => [
            'date' => $b['date'],
            'orders_count' => $b['orders_count'],
            'items_qty' => $b['items_qty'],
            'received_qty' => $b['received_qty'],
            'subtotal' => round($b['subtotal'], 2),
            'tax_total' => round($b['tax_total'], 2),
            'shipping_amount' => round($b['shipping_amount'], 2),
            'grand_total' => round($b['grand_total'], 2),
        ], $buckets));

        return [
            'rows' => $rows,
            'totals' => [
                'orders_count' => (int) array_sum(array_column($rows, 'orders_count')),
                'items_qty' => (int) array_sum(array_column($rows, 'items_qty')),
                'received_qty' => (int) array_sum(array_column($rows, 'received_qty')),
                'subtotal' => round((float) array_sum(array_column($rows, 'subtotal')), 2),
                'tax_total' => round((float) array_sum(array_column($rows, 'tax_total')), 2),
                'shipping_amount' => round((float) array_sum(array_column($rows, 'shipping_amount')), 2),
                'grand_total' => round((float) array_sum(array_column($rows, 'grand_total')), 2),
            ],
            'chart' => $this->buildChart($rows, 'date', ['grand_total']),
        ];
    }
}
