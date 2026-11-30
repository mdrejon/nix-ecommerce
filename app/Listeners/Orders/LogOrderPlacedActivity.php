<?php

namespace App\Listeners\Orders;

use App\Events\Orders\OrderPlaced;
use App\Services\Access\ActivityLogger;

class LogOrderPlacedActivity
{
    public function __construct(protected ActivityLogger $logger) {}

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order;

        $this->logger->log(
            'order_placed',
            $order,
            [
                'number' => $order->number,
                'grand_total' => (float) $order->grand_total,
                'currency' => $order->currency,
            ],
            $order->user_id,
        );
    }
}
