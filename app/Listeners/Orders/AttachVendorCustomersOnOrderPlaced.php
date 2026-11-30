<?php

namespace App\Listeners\Orders;

use App\Events\Orders\OrderPlaced;
use App\Models\VendorCustomer;

class AttachVendorCustomersOnOrderPlaced
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order;
        if ($order->user_id === null) {
            return;
        }

        $order->loadMissing('subOrders');
        foreach ($order->subOrders as $subOrder) {
            if ($subOrder->vendor_id !== null) {
                VendorCustomer::attachOnOrder((int) $subOrder->vendor_id, (int) $order->user_id);
            }
        }
    }
}
