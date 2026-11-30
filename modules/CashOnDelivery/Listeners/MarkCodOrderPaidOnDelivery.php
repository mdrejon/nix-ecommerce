<?php

namespace Modules\CashOnDelivery\Listeners;

use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Events\Orders\OrderStatusChanged;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use Modules\CashOnDelivery\Services\CashOnDeliveryGateway;

class MarkCodOrderPaidOnDelivery
{
    public function __construct(protected PaymentManager $payments) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->fresh(['status', 'subOrders.status']);
        if ($order === null) {
            return;
        }

        if ($order->payment_method !== CashOnDeliveryGateway::CODE || $order->payment_status === PaymentStatus::Paid) {
            return;
        }

        $targetTypes = [OrderStatusType::Delivered, OrderStatusType::Completed];

        if ($order->subOrders->isNotEmpty()) {
            $allDelivered = $order->subOrders->every(
                fn ($sub): bool => $sub->status !== null && in_array($sub->status->type, $targetTypes, true)
            );
        } else {
            $allDelivered = $order->status !== null && in_array($order->status->type, $targetTypes, true);
        }

        if (! $allDelivered) {
            return;
        }

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', CashOnDeliveryGateway::CODE)
            ->latest('id')
            ->first();

        if ($payment === null) {
            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'gateway' => CashOnDeliveryGateway::CODE,
                'gateway_reference' => 'COD-'.$order->number,
                'amount' => $order->grand_total,
                'currency' => $order->currency,
                'amount_charged' => $order->grand_total,
                'status' => PaymentRecordStatus::Pending,
            ]);
        }

        $this->payments->markPaid(
            $order,
            $payment,
            $payment->gateway_reference ?? 'COD-'.$order->number,
            ['collected_on_delivery' => true],
        );
    }
}
