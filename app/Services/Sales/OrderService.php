<?php

namespace App\Services\Sales;

use App\Contracts\StockKeeper;
use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Events\Orders\OrderStatusChanged;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\ShippingProvider;
use App\Models\SubOrder;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected OrderStateMachine $stateMachine,
        protected OrderStatusAggregator $aggregator,
        protected StockKeeper $stockKeeper,
        protected SettingsRepository $settings,
    ) {}

    public function changeSubOrderStatus(
        SubOrder $subOrder,
        OrderStatus $toStatus,
        ?User $actor = null,
        ?string $note = null,
        bool $notifyCustomer = false,
    ): SubOrder {
        return DB::transaction(function () use ($subOrder, $toStatus, $actor, $note, $notifyCustomer): SubOrder {
            $lockedOrder = Order::query()->where('id', $subOrder->order_id)->lockForUpdate()->firstOrFail();
            $lockedSub = SubOrder::query()
                ->where('id', $subOrder->id)
                ->with(['status', 'items'])
                ->lockForUpdate()
                ->firstOrFail();

            $fromStatus = $lockedSub->status;
            if ($fromStatus !== null && ! $this->stateMachine->canTransition($fromStatus->type, $toStatus->type)) {
                throw ValidationException::withMessages([
                    'order_status_id' => __('Transition from :from to :to is not permitted.', [
                        'from' => $fromStatus->name,
                        'to' => $toStatus->name,
                    ]),
                ]);
            }

            $updates = ['order_status_id' => $toStatus->id];
            if ($toStatus->type === OrderStatusType::Shipped && $lockedSub->shipped_at === null) {
                $updates['shipped_at'] = now();
            }
            if ($toStatus->type === OrderStatusType::Delivered && $lockedSub->delivered_at === null) {
                $updates['delivered_at'] = now();
            }
            if (in_array($toStatus->type, [OrderStatusType::Cancelled, OrderStatusType::Failed], true) && $lockedSub->cancelled_at === null) {
                $updates['cancelled_at'] = now();
            }

            $lockedSub->forceFill($updates)->save();

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'sub_order_id' => $lockedSub->id,
                'from_status_id' => $fromStatus?->id,
                'to_status_id' => $toStatus->id,
                'user_id' => $actor?->id,
                'note' => $note,
                'customer_notified' => $notifyCustomer,
                'created_at' => now(),
            ]);

            if (
                in_array($toStatus->type, [OrderStatusType::Cancelled, OrderStatusType::Failed], true)
                && ! in_array($fromStatus?->type, [OrderStatusType::Cancelled, OrderStatusType::Failed, OrderStatusType::Refunded], true)
            ) {
                $this->restoreSubOrderStock($lockedSub);
                $this->releaseSubOrderCouponUsage($lockedOrder, $lockedSub);
            }

            $freshOrder = $this->aggregator->sync($lockedOrder);

            OrderStatusChanged::dispatch($freshOrder, $lockedSub->fresh('status'), $fromStatus, $toStatus);

            return $lockedSub->fresh(['status', 'items', 'vendor']);
        });
    }

    public function changeOrderStatus(
        Order $order,
        OrderStatus $toStatus,
        ?User $actor = null,
        ?string $note = null,
        bool $notifyCustomer = false,
    ): Order {
        return DB::transaction(function () use ($order, $toStatus, $actor, $note, $notifyCustomer): Order {
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->with(['status', 'subOrders.status'])
                ->lockForUpdate()
                ->firstOrFail();

            $fromOrderStatus = $lockedOrder->status;
            if ($fromOrderStatus !== null && ! $this->stateMachine->canTransition($fromOrderStatus->type, $toStatus->type)) {
                throw ValidationException::withMessages([
                    'order_status_id' => __('Transition from :from to :to is not permitted.', [
                        'from' => $fromOrderStatus->name,
                        'to' => $toStatus->name,
                    ]),
                ]);
            }

            foreach ($lockedOrder->subOrders as $sub) {
                if ($sub->status !== null && $this->stateMachine->canTransition($sub->status->type, $toStatus->type)) {
                    $this->changeSubOrderStatus($sub, $toStatus, $actor, $note, $notifyCustomer);
                }
            }

            return $this->aggregator->sync($lockedOrder);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createShipment(SubOrder $subOrder, array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($subOrder, $data, $actor): Shipment {
            $lockedSub = SubOrder::query()
                ->where('id', $subOrder->id)
                ->with(['items', 'status', 'order'])
                ->lockForUpdate()
                ->firstOrFail();

            $provider = ! empty($data['shipping_provider_id'])
                ? ShippingProvider::query()->find((int) $data['shipping_provider_id'])
                : null;

            $trackingNumber = trim((string) ($data['tracking_number'] ?? '')) ?: null;
            $trackingUrl = trim((string) ($data['tracking_url'] ?? '')) ?: $provider?->buildTrackingUrl($trackingNumber);

            $requestedItems = is_array($data['items'] ?? null) ? $data['items'] : [];
            if ($requestedItems === []) {
                // Default to shipping all remaining quantities on this sub-order
                foreach ($lockedSub->items as $item) {
                    $remaining = max(0, (int) $item->qty - (int) $item->shipped_qty);
                    if ($remaining > 0) {
                        $requestedItems[] = ['order_item_id' => $item->id, 'qty' => $remaining];
                    }
                }
            }

            if ($requestedItems === []) {
                throw ValidationException::withMessages([
                    'items' => __('No shippable item quantities remain on this sub-order.'),
                ]);
            }

            $shipment = Shipment::query()->create([
                'order_id' => $lockedSub->order_id,
                'sub_order_id' => $lockedSub->id,
                'shipping_provider_id' => $provider?->id,
                'provider_name' => $data['provider_name'] ?? $provider?->name,
                'tracking_number' => $trackingNumber,
                'tracking_url' => $trackingUrl,
                'status' => 'shipped',
                'shipped_at' => now(),
                'note' => $data['note'] ?? null,
                'created_by' => $actor?->id,
            ]);

            $subItemsById = $lockedSub->items->keyBy('id');

            foreach ($requestedItems as $idx => $row) {
                $itemId = (int) ($row['order_item_id'] ?? 0);
                $qty = (int) ($row['qty'] ?? 0);
                $orderItem = $subItemsById->get($itemId);

                if ($orderItem === null) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.order_item_id" => __('Order item does not belong to this sub-order.'),
                    ]);
                }

                $remaining = max(0, (int) $orderItem->qty - (int) $orderItem->shipped_qty);
                if ($qty < 1 || $qty > $remaining) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.qty" => __('Quantity must be between 1 and :max.', ['max' => $remaining]),
                    ]);
                }

                ShipmentItem::query()->create([
                    'shipment_id' => $shipment->id,
                    'order_item_id' => $orderItem->id,
                    'qty' => $qty,
                ]);

                $orderItem->increment('shipped_qty', $qty);
            }

            $shippedStatus = OrderStatus::query()
                ->where('type', OrderStatusType::Shipped)
                ->orderBy('sort_order')
                ->first();

            if (
                $shippedStatus !== null
                && $lockedSub->status !== null
                && $this->stateMachine->canTransition($lockedSub->status->type, OrderStatusType::Shipped)
            ) {
                $this->changeSubOrderStatus($lockedSub, $shippedStatus, $actor, __('Shipment created.'), false);
            }

            return $shipment->fresh(['items.orderItem', 'provider']);
        });
    }

    public function markPaid(Order $order, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $actor): Order {
            $lockedOrder = Order::query()->where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_status !== PaymentStatus::Paid) {
                $lockedOrder->forceFill([
                    'payment_status' => PaymentStatus::Paid,
                    'paid_total' => $lockedOrder->grand_total,
                    'paid_at' => $lockedOrder->paid_at ?? now(),
                ])->save();

                $pendingPayment = Payment::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('status', PaymentRecordStatus::Pending->value)
                    ->latest('id')
                    ->first();

                if ($pendingPayment !== null) {
                    $pendingPayment->forceFill([
                        'status' => PaymentRecordStatus::Succeeded,
                        'paid_at' => now(),
                        'payload' => array_merge((array) ($pendingPayment->payload ?? []), [
                            'marked_paid_by' => $actor?->id,
                        ]),
                    ])->save();
                } else {
                    Payment::query()->create([
                        'order_id' => $lockedOrder->id,
                        'user_id' => $lockedOrder->user_id,
                        'gateway' => $lockedOrder->payment_method ?: 'manual',
                        'gateway_reference' => 'MANUAL-'.$lockedOrder->number,
                        'amount' => $lockedOrder->grand_total,
                        'currency' => $lockedOrder->currency,
                        'amount_charged' => $lockedOrder->grand_total,
                        'status' => PaymentRecordStatus::Succeeded,
                        'paid_at' => now(),
                        'payload' => ['marked_paid_by' => $actor?->id],
                    ]);
                }
            }

            return $lockedOrder->fresh(['payments', 'status', 'subOrders.status']);
        });
    }

    public function invoiceResponse(Order $order, ?SubOrder $scopedSubOrder = null): Response
    {
        $order->loadMissing([
            'addresses.country',
            'addresses.state',
            'addresses.city',
            'subOrders.vendor',
            'subOrders.items',
            'subOrders.status',
            'status',
        ]);

        $invoiceSettings = (array) $this->settings->get('invoice.document', []);
        $prefix = (string) $this->settings->get('order.invoice_prefix', 'INV-');
        $siteName = (string) $this->settings->get('general.site_name', config('app.name', 'NIX eCommerce'));

        $subOrders = $scopedSubOrder !== null
            ? $order->subOrders->where('id', $scopedSubOrder->id)->values()
            : $order->subOrders;

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'subOrders' => $subOrders,
            'scopedSubOrder' => $scopedSubOrder,
            'invoiceNumber' => $prefix.($scopedSubOrder?->number ?? $order->number),
            'invoiceSettings' => $invoiceSettings,
            'siteName' => $siteName,
        ]);

        $filename = ($scopedSubOrder?->number ?? $order->number).'-invoice.pdf';

        return $pdf->stream($filename);
    }

    protected function restoreSubOrderStock(SubOrder $subOrder): void
    {
        foreach ($subOrder->items as $item) {
            $this->stockKeeper->restore(
                productId: (int) $item->product_id,
                variationId: $item->variation_id ? (int) $item->variation_id : null,
                qty: (int) $item->qty,
                vendorId: $item->vendor_id ? (int) $item->vendor_id : null,
                context: ['reason' => 'cancel_restock', 'sub_order_id' => $subOrder->id],
            );
        }
    }

    protected function releaseSubOrderCouponUsage(Order $order, SubOrder $subOrder): void
    {
        $redemptions = CouponRedemption::query()
            ->where('order_id', $order->id)
            ->get();

        if ($redemptions->isEmpty()) {
            return;
        }

        $allCancelled = $order->subOrders()
            ->where('id', '!=', $subOrder->id)
            ->with('status')
            ->get()
            ->every(fn (SubOrder $so): bool => in_array($so->status?->type, [OrderStatusType::Cancelled, OrderStatusType::Failed], true));

        if (! $allCancelled) {
            return;
        }

        foreach ($redemptions as $redemption) {
            Coupon::query()
                ->where('id', $redemption->coupon_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }
    }
}
