<?php

namespace Modules\AdvanceReport\Services;

use App\Enums\OrderStatusType;
use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\SubOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\AdvanceReport\Models\DailySalesStat;

class DailyStatsService
{
    /**
     * Rebuild daily_sales_stats rows for every date between $from and $to (inclusive).
     */
    public function rebuildRange(string $from, string $to): int
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $count = 0;

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $count += $this->rebuildDate($cursor->toDateString());
        }

        return $count;
    }

    /**
     * Rebuild platform (vendor_id = null) and per-vendor daily stats for one calendar date.
     */
    public function rebuildDate(string $date): int
    {
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd = Carbon::parse($date)->endOfDay();

        $excludedStatusIds = OrderStatus::query()
            ->whereIn('type', [OrderStatusType::Cancelled->value, OrderStatusType::Failed->value])
            ->pluck('id')
            ->all();

        $written = 0;

        // 1. Platform-wide row (vendor_id = null)
        $orders = Order::query()
            ->whereNotIn('order_status_id', $excludedStatusIds)
            ->whereBetween('placed_at', [$dayStart, $dayEnd])
            ->get([
                'id',
                'subtotal',
                'discount_total',
                'tax_total',
                'shipping_total',
                'refunded_total',
                'grand_total',
            ]);

        $orderIds = $orders->pluck('id')->all();

        if ($orderIds !== []) {
            $itemAgg = OrderItem::query()
                ->whereIn('order_id', $orderIds)
                ->selectRaw('COALESCE(SUM(qty), 0) as items_sold, COALESCE(SUM(cost_price * qty), 0) as total_cost')
                ->first();

            $gross = round((float) $orders->sum('subtotal'), 2);
            $discount = round((float) $orders->sum('discount_total'), 2);
            $tax = round((float) $orders->sum('tax_total'), 2);
            $shipping = round((float) $orders->sum('shipping_total'), 2);
            $refunds = round((float) $orders->sum('refunded_total'), 2);
            $cost = round((float) ($itemAgg?->total_cost ?? 0), 2);
            $net = round((float) $orders->sum('grand_total') - $refunds, 2);
            $profit = round(($gross - $discount - $refunds) - $cost, 2);

            $this->upsertStat($date, null, [
                'orders_count' => $orders->count(),
                'items_sold' => (int) ($itemAgg?->items_sold ?? 0),
                'gross' => $gross,
                'discount' => $discount,
                'tax' => $tax,
                'shipping' => $shipping,
                'refunds' => $refunds,
                'cost' => $cost,
                'net' => $net,
                'profit' => $profit,
            ]);
            $written++;
        } else {
            DailySalesStat::query()->whereDate('date', $date)->whereNull('vendor_id')->delete();
        }

        // 2. Per-vendor rows from sub_orders
        $subOrders = SubOrder::query()
            ->join('orders', 'orders.id', '=', 'sub_orders.order_id')
            ->whereNotNull('sub_orders.vendor_id')
            ->whereNotIn('sub_orders.order_status_id', $excludedStatusIds)
            ->whereBetween('orders.placed_at', [$dayStart, $dayEnd])
            ->get([
                'sub_orders.id',
                'sub_orders.vendor_id',
                'sub_orders.subtotal',
                'sub_orders.discount_total',
                'sub_orders.tax_total',
                'sub_orders.shipping_total',
                'sub_orders.grand_total',
            ]);

        $vendorGroups = $subOrders->groupBy('vendor_id');
        $activeVendorIds = $vendorGroups->keys()->map(fn (mixed $id): int => (int) $id)->all();

        DailySalesStat::query()
            ->whereDate('date', $date)
            ->whereNotNull('vendor_id')
            ->when($activeVendorIds !== [], fn ($q) => $q->whereNotIn('vendor_id', $activeVendorIds))
            ->delete();

        foreach ($vendorGroups as $vendorId => $group) {
            $subIds = $group->pluck('id')->all();

            $itemAgg = OrderItem::query()
                ->whereIn('sub_order_id', $subIds)
                ->selectRaw('COALESCE(SUM(qty), 0) as items_sold, COALESCE(SUM(cost_price * qty), 0) as total_cost')
                ->first();

            $refunds = 0.0;
            if (module_enabled('Refund') && Schema::hasTable('refunds')) {
                $refunds = round((float) DB::table('refunds')
                    ->join('orders', 'orders.id', '=', 'refunds.order_id')
                    ->where('refunds.vendor_id', (int) $vendorId)
                    ->where('refunds.status', RefundStatus::Refunded->value)
                    ->whereBetween('orders.placed_at', [$dayStart, $dayEnd])
                    ->sum('refunds.amount'), 2);
            }

            $gross = round((float) $group->sum('subtotal'), 2);
            $discount = round((float) $group->sum('discount_total'), 2);
            $tax = round((float) $group->sum('tax_total'), 2);
            $shipping = round((float) $group->sum('shipping_total'), 2);
            $cost = round((float) ($itemAgg?->total_cost ?? 0), 2);
            $net = round((float) $group->sum('grand_total') - $refunds, 2);
            $profit = round(($gross - $discount - $refunds) - $cost, 2);

            $this->upsertStat($date, (int) $vendorId, [
                'orders_count' => $group->count(),
                'items_sold' => (int) ($itemAgg?->items_sold ?? 0),
                'gross' => $gross,
                'discount' => $discount,
                'tax' => $tax,
                'shipping' => $shipping,
                'refunds' => $refunds,
                'cost' => $cost,
                'net' => $net,
                'profit' => $profit,
            ]);
            $written++;
        }

        return $written;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function upsertStat(string $date, ?int $vendorId, array $attributes): void
    {
        $existing = DailySalesStat::query()
            ->whereDate('date', $date)
            ->when($vendorId === null, fn ($q) => $q->whereNull('vendor_id'), fn ($q) => $q->where('vendor_id', $vendorId))
            ->first();

        if ($existing !== null) {
            $existing->update($attributes);

            return;
        }

        DailySalesStat::query()->create([
            'date' => $date,
            'vendor_id' => $vendorId,
            ...$attributes,
        ]);
    }
}
