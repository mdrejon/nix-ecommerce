<?php

namespace App\Events\Orders;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\SubOrder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusChanged
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly ?SubOrder $subOrder,
        public readonly ?OrderStatus $fromStatus,
        public readonly OrderStatus $toStatus,
    ) {}
}
