<?php

namespace App\Listeners\Notifications;

use App\Enums\NotificationAudience;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Services\Notifications\NotificationDispatcher;

class DispatchOrderNotifications
{
    public function __construct(protected NotificationDispatcher $dispatcher) {}

    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['user', 'status', 'subOrders.vendor']);
        $customerName = trim((string) ($order->user?->name ?: ($order->billing_address['first_name'] ?? 'Customer')));

        $baseData = [
            'order_number' => $order->number,
            'customer_name' => $customerName,
            'total' => number_format((float) $order->grand_total, 2),
            'currency' => (string) $order->currency,
            'status' => (string) ($order->status?->name ?? 'Pending'),
            'order_url' => route('account.orders.show', ['number' => $order->number]),
            'vendor_name' => 'All Vendors',
        ];

        if ($order->user !== null) {
            $this->dispatcher->dispatch('order_placed', NotificationAudience::Customer, $order->user, $baseData);
        }

        foreach ($order->subOrders as $subOrder) {
            $owner = $subOrder->vendor?->ownerUser();
            if ($owner !== null) {
                $this->dispatcher->dispatch('order_placed', NotificationAudience::Vendor, $owner, [
                    ...$baseData,
                    'sub_order_number' => $subOrder->number,
                    'total' => number_format((float) $subOrder->grand_total, 2),
                    'vendor_name' => (string) ($subOrder->vendor?->name ?? 'Vendor'),
                    'order_url' => route('vendor.orders.show', ['number' => $subOrder->number]),
                ]);
            }
        }

        $this->dispatcher->dispatch(
            'order_placed',
            NotificationAudience::Admin,
            $this->dispatcher->adminRecipients(),
            [
                ...$baseData,
                'order_url' => route('admin.orders.show', ['number' => $order->number]),
            ],
        );
    }

    public function handleOrderStatusChanged(OrderStatusChanged $event): void
    {
        $order = $event->order->loadMissing(['user']);
        $subOrder = $event->subOrder?->loadMissing(['vendor']);
        $customerName = trim((string) ($order->user?->name ?: ($order->billing_address['first_name'] ?? 'Customer')));

        $data = [
            'order_number' => $order->number,
            'sub_order_number' => (string) ($subOrder?->number ?? ''),
            'customer_name' => $customerName,
            'old_status' => (string) ($event->fromStatus?->name ?? ''),
            'new_status' => (string) $event->toStatus->name,
            'note' => '',
            'order_url' => route('account.orders.show', ['number' => $order->number]),
        ];

        if ($order->user !== null) {
            $this->dispatcher->dispatch('order_status_changed', NotificationAudience::Customer, $order->user, $data);
        }

        $vendorOwner = $subOrder?->vendor?->ownerUser();
        if ($vendorOwner !== null) {
            $this->dispatcher->dispatch('order_status_changed', NotificationAudience::Vendor, $vendorOwner, [
                ...$data,
                'order_url' => route('vendor.orders.show', ['number' => $subOrder->number]),
            ]);
        }
    }
}
