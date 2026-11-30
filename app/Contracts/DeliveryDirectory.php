<?php

namespace App\Contracts;

use App\Models\Order;

interface DeliveryDirectory
{
    /**
     * List active delivery men available for assignment (optionally scoped to a vendor).
     *
     * @return list<array<string, mixed>>
     */
    public function availableDeliveryMen(?int $vendorId = null): array;

    /**
     * Return assignment summaries keyed by sub_order_id for an order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function assignmentsForOrder(Order $order): array;
}
