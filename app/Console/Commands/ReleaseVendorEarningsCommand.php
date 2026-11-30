<?php

namespace App\Console\Commands;

use App\Enums\EarningStatus;
use App\Models\SubOrder;
use App\Models\Vendor;
use App\Services\Finance\WalletService;
use App\Support\Settings\SettingsRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseVendorEarningsCommand extends Command
{
    protected $signature = 'earnings:release';

    protected $description = 'Release pending vendor earnings into available wallet balances after the hold window.';

    public function handle(WalletService $wallets, SettingsRepository $settings): int
    {
        $holdDays = max(0, (int) $settings->get('vendor.earning_hold_days', 7));
        $cutoff = now()->subDays($holdDays);

        $candidates = SubOrder::query()
            ->where('earning_status', EarningStatus::Pending->value)
            ->whereNotNull('vendor_id')
            ->where('vendor_earning', '>', 0)
            ->where(function ($q) use ($cutoff): void {
                $q->where('delivered_at', '<=', $cutoff)
                    ->orWhere(fn ($sub) => $sub->whereNull('delivered_at')->where('updated_at', '<=', $cutoff));
            })
            ->pluck('id');

        $releasedCount = 0;

        foreach ($candidates as $subOrderId) {
            DB::transaction(function () use ($subOrderId, $wallets, &$releasedCount): void {
                $lockedSub = SubOrder::query()
                    ->where('id', $subOrderId)
                    ->lockForUpdate()
                    ->first();

                if ($lockedSub === null || $lockedSub->earning_status !== EarningStatus::Pending) {
                    return;
                }

                $vendor = Vendor::query()->find($lockedSub->vendor_id);
                if ($vendor === null) {
                    return;
                }

                $wallets->releasePending(
                    owner: $vendor,
                    amount: (float) $lockedSub->vendor_earning,
                    description: __('Released earning for sub-order :num', ['num' => $lockedSub->number]),
                    reference: $lockedSub,
                );

                $lockedSub->forceFill([
                    'earning_status' => EarningStatus::Released,
                    'earning_released_at' => now(),
                ])->save();

                $releasedCount++;
            });
        }

        $this->info("Released {$releasedCount} pending vendor earnings.");

        return self::SUCCESS;
    }
}
