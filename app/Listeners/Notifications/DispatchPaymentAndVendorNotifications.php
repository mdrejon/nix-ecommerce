<?php

namespace App\Listeners\Notifications;

use App\Enums\NotificationAudience;
use App\Events\Payments\PaymentSucceeded;
use App\Events\Vendors\VendorRegistered;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Auth\Events\Registered;

class DispatchPaymentAndVendorNotifications
{
    public function __construct(protected NotificationDispatcher $dispatcher) {}

    public function handleUserRegistered(Registered $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->dispatcher->dispatch('user_registered', NotificationAudience::Customer, $event->user, [
            'name' => $event->user->name,
            'email' => $event->user->email ?? '',
            'login_url' => route('login'),
        ]);
    }

    public function handlePaymentSucceeded(PaymentSucceeded $event): void
    {
        $order = $event->order->loadMissing(['user']);
        $payment = $event->payment;
        $customerName = trim((string) ($order->user?->name ?: ($order->billing_address['first_name'] ?? 'Customer')));

        $data = [
            'order_number' => $order->number,
            'customer_name' => $customerName,
            'amount' => number_format((float) $payment->amount, 2),
            'currency' => (string) $order->currency,
            'gateway' => (string) $payment->gateway,
            'reference' => (string) ($payment->gateway_reference ?? $payment->id),
            'order_url' => route('account.orders.show', ['number' => $order->number]),
        ];

        if ($order->user !== null) {
            $this->dispatcher->dispatch('payment_received', NotificationAudience::Customer, $order->user, $data);
        }

        $this->dispatcher->dispatch(
            'payment_received',
            NotificationAudience::Admin,
            $this->dispatcher->adminRecipients(),
            [
                ...$data,
                'order_url' => route('admin.orders.show', ['number' => $order->number]),
            ],
        );
    }

    public function handleVendorRegistered(VendorRegistered $event): void
    {
        $vendor = Vendor::query()->find($event->vendorId);
        $owner = User::query()->find($event->userId);

        if ($vendor === null || $owner === null) {
            return;
        }

        $data = [
            'vendor_name' => $vendor->name,
            'owner_name' => $owner->name,
            'email' => $owner->email ?? '',
            'vendor_url' => route('vendor.dashboard'),
        ];

        $this->dispatcher->dispatch('vendor_registered', NotificationAudience::Vendor, $owner, $data);
        $this->dispatcher->dispatch(
            'vendor_registered',
            NotificationAudience::Admin,
            $this->dispatcher->adminRecipients(),
            [
                ...$data,
                'vendor_url' => route('admin.vendors.edit', ['vendor' => $vendor->id]),
            ],
        );
    }
}
