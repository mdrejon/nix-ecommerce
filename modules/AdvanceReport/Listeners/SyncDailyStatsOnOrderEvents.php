<?php

namespace Modules\AdvanceReport\Listeners;

use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Events\Payments\PaymentSucceeded;
use Illuminate\Support\Carbon;
use Modules\AdvanceReport\Services\DailyStatsService;

class SyncDailyStatsOnOrderEvents
{
    public function __construct(protected DailyStatsService $stats) {}

    public function handle(OrderPlaced|OrderStatusChanged|PaymentSucceeded $event): void
    {
        $order = $event->order;
        $date = Carbon::parse($order->placed_at ?? $order->created_at ?? now())->toDateString();

        $this->stats->rebuildDate($date);
    }
}
