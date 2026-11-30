<?php

namespace App\Console\Commands;

use App\Contracts\StockKeeper;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Support\Settings\SettingsRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CancelUnpaidOrdersCommand extends Command
{
    protected $signature = 'orders:cancel-unpaid';

    protected $description = 'Cancel unpaid online orders past payment.unpaid_timeout_minutes and restore stock/coupons';

    public function handle(SettingsRepository $settings, StockKeeper $stockKeeper): int
    {
        $timeoutMinutes = max(1, (int) $settings->get('payment.unpaid_timeout_minutes', 60));
        $cutoff = now()->subMinutes($timeoutMinutes);

        $cancelledStatus = OrderStatus::query()->where('type', OrderStatusType::Cancelled)->first();
        if ($cancelledStatus === null) {
            return self::SUCCESS;
        }

        $orders = Order::query()
            ->where('payment_status', PaymentStatus::Unpaid)
            ->where('payment_method', '!=', 'cod')
            ->whereHas('status', fn ($q) => $q->where('type', OrderStatusType::Pending))
            ->where('placed_at', '<', $cutoff)
            ->with(['subOrders', 'items', 'couponRedemptions'])
            ->get();

        $count = 0;

        foreach ($orders as $order) {
            DB::transaction(function () use ($order, $cancelledStatus, $stockKeeper): void {
                $previousStatusId = $order->order_status_id;

                $order->update([
                    'order_status_id' => $cancelledStatus->id,
                    'cancelled_at' => now(),
                ]);

                foreach ($order->subOrders as $subOrder) {
                    $subPrev = $subOrder->order_status_id;
                    $subOrder->update([
                        'order_status_id' => $cancelledStatus->id,
                        'cancelled_at' => now(),
                    ]);

                    OrderStatusHistory::query()->create([
                        'order_id' => $order->id,
                        'sub_order_id' => $subOrder->id,
                        'from_status_id' => $subPrev ?: $previousStatusId,
                        'to_status_id' => $cancelledStatus->id,
                        'note' => __('Auto-cancelled due to unpaid timeout.'),
                        'customer_notified' => true,
                        'created_at' => now(),
                    ]);
                }

                foreach ($order->items as $item) {
                    if ($item->product_id !== null) {
                        $stockKeeper->restore(
                            productId: $item->product_id,
                            variationId: $item->variation_id,
                            qty: $item->qty,
                            vendorId: $item->vendor_id,
                            context: ['reference' => $order],
                        );
                    }
                }

                foreach ($order->couponRedemptions as $redemption) {
                    Coupon::query()
                        ->where('id', $redemption->coupon_id)
                        ->where('used_count', '>', 0)
                        ->decrement('used_count');
                }
            });

            $count++;
        }

        $this->info("Cancelled {$count} unpaid order(s).");

        return self::SUCCESS;
    }
}
