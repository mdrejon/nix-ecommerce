<?php

namespace App\Listeners\Finance;

use App\Enums\EarningStatus;
use App\Enums\OrderStatusType;
use App\Enums\TransactionType;
use App\Events\Orders\OrderStatusChanged;
use App\Models\SubOrder;
use App\Models\Vendor;
use App\Services\Finance\WalletService;
use Illuminate\Support\Facades\DB;

class CreditVendorPendingEarningOnDelivery
{
    public function __construct(protected WalletService $wallets) {}

    public function handle(OrderStatusChanged $event): void
    {
        if (! in_array($event->toStatus->type, [OrderStatusType::Delivered, OrderStatusType::Completed], true)) {
            return;
        }

        $subOrders = $event->subOrder !== null
            ? collect([$event->subOrder])
            : $event->order->subOrders()->get();

        foreach ($subOrders as $sub) {
            if ($sub->vendor_id === null || (float) $sub->vendor_earning <= 0) {
                continue;
            }

            DB::transaction(function () use ($sub): void {
                $lockedSub = SubOrder::query()
                    ->where('id', $sub->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedSub === null || $lockedSub->earning_status !== EarningStatus::None) {
                    return;
                }

                $vendor = Vendor::query()->find($lockedSub->vendor_id);
                if ($vendor === null) {
                    return;
                }

                $lockedSub->forceFill([
                    'earning_status' => EarningStatus::Pending,
                    'delivered_at' => $lockedSub->delivered_at ?? now(),
                ])->save();

                $this->wallets->holdPending(
                    owner: $vendor,
                    amount: (float) $lockedSub->vendor_earning,
                    type: TransactionType::VendorEarning,
                    description: __('Vendor earning for sub-order :num', ['num' => $lockedSub->number]),
                    reference: $lockedSub,
                );
            });
        }
    }
}
