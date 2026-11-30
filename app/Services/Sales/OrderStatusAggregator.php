<?php

namespace App\Services\Sales;

use App\Enums\OrderStatusType;
use App\Models\Order;
use App\Models\OrderStatus;

class OrderStatusAggregator
{
    public function sync(Order $order): Order
    {
        $order->load(['subOrders.status', 'status']);

        $subOrders = $order->subOrders;
        if ($subOrders->isEmpty()) {
            return $order;
        }

        $types = $subOrders
            ->map(fn ($so): ?string => $so->status?->type?->value)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($types === []) {
            return $order;
        }

        $targetStatus = null;

        if (count($types) === 1) {
            // All sub-orders share the same system type -> use matching status
            $firstStatusId = $subOrders->first()->order_status_id;
            $allSameId = $subOrders->every(fn ($so): bool => (int) $so->order_status_id === (int) $firstStatusId);

            $targetStatus = $allSameId
                ? $subOrders->first()->status
                : $this->defaultStatusForType(OrderStatusType::from($types[0]));
        } elseif (array_intersect($types, [
            OrderStatusType::Processing->value,
            OrderStatusType::OnHold->value,
            OrderStatusType::Shipped->value,
        ]) !== []) {
            // Any in-flight sub-order -> parent status is Processing (§8.4)
            $targetStatus = $this->defaultStatusForType(OrderStatusType::Processing);
        } elseif (in_array(OrderStatusType::Pending->value, $types, true)) {
            $targetStatus = $this->defaultStatusForType(OrderStatusType::Pending);
        } elseif (in_array(OrderStatusType::Delivered->value, $types, true)) {
            $targetStatus = $this->defaultStatusForType(OrderStatusType::Delivered);
        } elseif (in_array(OrderStatusType::Completed->value, $types, true)) {
            $targetStatus = $this->defaultStatusForType(OrderStatusType::Completed);
        } elseif (in_array(OrderStatusType::Refunded->value, $types, true)) {
            $targetStatus = $this->defaultStatusForType(OrderStatusType::Refunded);
        } else {
            $targetStatus = $this->defaultStatusForType(OrderStatusType::Cancelled);
        }

        if ($targetStatus !== null && (int) $order->order_status_id !== (int) $targetStatus->id) {
            $updates = ['order_status_id' => $targetStatus->id];

            if ($targetStatus->type === OrderStatusType::Completed && $order->completed_at === null) {
                $updates['completed_at'] = now();
            }

            if ($targetStatus->type === OrderStatusType::Cancelled && $order->cancelled_at === null) {
                $updates['cancelled_at'] = now();
            }

            $order->forceFill($updates)->save();
        }

        return $order->fresh(['status', 'subOrders.status']);
    }

    protected function defaultStatusForType(OrderStatusType $type): ?OrderStatus
    {
        return OrderStatus::query()
            ->where('type', $type->value)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }
}
