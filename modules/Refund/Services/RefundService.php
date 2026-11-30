<?php

namespace Modules\Refund\Services;

use App\Contracts\StockKeeper;
use App\Enums\NotificationAudience;
use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundMethod;
use App\Enums\RefundStatus;
use App\Enums\TransactionType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Finance\WalletService;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\MediaManager\Services\MediaService;
use Modules\Refund\Models\Refund;
use Modules\Refund\Models\RefundMessage;

class RefundService
{
    public function __construct(
        protected WalletService $wallets,
        protected PaymentManager $payments,
        protected StockKeeper $stock,
        protected NotificationDispatcher $notifications,
    ) {}

    public function assertEligible(OrderItem $item, User $customer, int $qty): void
    {
        $item->loadMissing(['order', 'subOrder.status']);
        $order = $item->order;
        $subOrder = $item->subOrder;

        if ($order === null || $subOrder === null || (int) $order->user_id !== (int) $customer->id) {
            throw ValidationException::withMessages([
                'order_item_id' => __('You cannot request a refund for this order item.'),
            ]);
        }

        if (! $item->is_refundable) {
            throw ValidationException::withMessages([
                'order_item_id' => __('This item is not eligible for a refund.'),
            ]);
        }

        if (! in_array($subOrder->status?->type, [OrderStatusType::Delivered, OrderStatusType::Completed], true)) {
            throw ValidationException::withMessages([
                'order_item_id' => __('Refunds can only be requested after the sub-order has been delivered.'),
            ]);
        }

        $refundDays = (int) setting('refund.default_days', 7);
        $refundUntil = $item->refund_until ?? $subOrder->delivered_at?->copy()->addDays(max(0, $refundDays));

        if ($refundUntil === null || now()->greaterThan($refundUntil)) {
            throw ValidationException::withMessages([
                'order_item_id' => __('The refund window for this item has expired.'),
            ]);
        }

        $openQty = (int) Refund::query()
            ->where('order_item_id', $item->id)
            ->whereIn('status', [
                RefundStatus::Pending->value,
                RefundStatus::VendorAccepted->value,
                RefundStatus::Accepted->value,
            ])
            ->sum('qty');

        $remainingQty = max(0, (int) $item->qty - (int) $item->refunded_qty - $openQty);

        if ($qty < 1 || $qty > $remainingQty) {
            throw ValidationException::withMessages([
                'qty' => __('Requested quantity exceeds remaining refundable quantity (:remaining).', ['remaining' => $remainingQty]),
            ]);
        }
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    public function requestRefund(
        User $customer,
        OrderItem $item,
        int $qty,
        ?int $reasonId,
        ?string $details,
        array $attachments = [],
    ): Refund {
        $this->assertEligible($item, $customer, $qty);

        $refund = DB::transaction(function () use ($customer, $item, $qty, $reasonId, $details, $attachments): Refund {
            $unitRefundable = (float) $item->total / max(1, (int) $item->qty);
            $amount = round($unitRefundable * $qty, 2);

            $refund = Refund::query()->create([
                'number' => 'RFD-'.strtoupper(Str::random(10)),
                'order_id' => $item->order_id,
                'sub_order_id' => $item->sub_order_id,
                'order_item_id' => $item->id,
                'user_id' => $customer->id,
                'vendor_id' => $item->vendor_id,
                'refund_reason_id' => $reasonId,
                'qty' => $qty,
                'amount' => $amount,
                'details' => $details,
                'status' => RefundStatus::Pending,
            ]);

            if ($details !== null && trim($details) !== '' || $attachments !== []) {
                $msg = RefundMessage::query()->create([
                    'refund_id' => $refund->id,
                    'user_id' => $customer->id,
                    'message' => trim((string) ($details ?: __('Refund requested.'))),
                ]);

                $this->attachFiles($msg, $attachments, $customer);
            }

            return $refund;
        });

        $this->notifyRequested($refund);

        return $refund->fresh(['reason', 'order', 'subOrder', 'orderItem', 'messages.media']);
    }

    public function addMessage(Refund $refund, User $sender, string $body, array $attachments = []): RefundMessage
    {
        $message = RefundMessage::query()->create([
            'refund_id' => $refund->id,
            'user_id' => $sender->id,
            'message' => $body,
        ]);

        $this->attachFiles($message, $attachments, $sender);

        return $message->fresh(['user', 'media']);
    }

    public function vendorRespond(
        Refund $refund,
        int $vendorId,
        User $actor,
        string $decision,
        ?string $note = null,
    ): Refund {
        if ((int) $refund->vendor_id !== $vendorId) {
            abort(403);
        }

        if ($refund->status !== RefundStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => __('Only pending refund requests can be updated by the vendor.'),
            ]);
        }

        if ($decision === 'decline') {
            return $this->process($refund, RefundStatus::Declined, RefundMethod::Wallet, false, $actor, $note);
        }

        $requireAdminApproval = (bool) setting('refund.require_admin_approval', true);
        if ($requireAdminApproval) {
            $refund->forceFill(['status' => RefundStatus::VendorAccepted])->save();

            if ($note !== null && trim($note) !== '') {
                $this->addMessage($refund, $actor, trim($note));
            }

            return $refund->fresh(['reason', 'order', 'subOrder', 'orderItem', 'messages']);
        }

        return $this->process($refund, RefundStatus::Accepted, RefundMethod::Wallet, false, $actor, $note);
    }

    public function process(
        Refund $refund,
        RefundStatus $targetStatus,
        RefundMethod $method,
        bool $restock,
        User $actor,
        ?string $note = null,
    ): Refund {
        $processed = DB::transaction(function () use ($refund, $targetStatus, $method, $restock, $actor, $note): Refund {
            $locked = Refund::query()->where('id', $refund->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === RefundStatus::Refunded) {
                throw ValidationException::withMessages([
                    'status' => __('This refund request has already been settled.'),
                ]);
            }

            if (in_array($targetStatus, [RefundStatus::Declined, RefundStatus::Cancelled], true)) {
                $locked->forceFill([
                    'status' => $targetStatus,
                    'processed_by' => $actor->id,
                    'processed_at' => now(),
                ])->save();

                if ($note !== null && trim($note) !== '') {
                    $this->addMessage($locked, $actor, trim($note));
                }

                return $locked;
            }

            $item = OrderItem::query()->where('id', $locked->order_item_id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->where('id', $locked->order_id)->lockForUpdate()->firstOrFail();
            $subOrder = SubOrder::query()->where('id', $locked->sub_order_id)->lockForUpdate()->firstOrFail();
            $customer = User::query()->findOrFail($locked->user_id);

            $refundAmount = round((float) $locked->amount, 2);
            $commissionPerUnit = (float) $item->commission_amount / max(1, (int) $item->qty);
            $commissionShare = round($commissionPerUnit * $locked->qty, 2);
            $vendorDebitAmount = round(max(0.0, $refundAmount - $commissionShare), 2);

            if ($method === RefundMethod::Wallet) {
                $this->wallets->credit(
                    owner: $customer,
                    amount: $refundAmount,
                    type: TransactionType::Refund,
                    description: __('Refund :number for order :order', ['number' => $locked->number, 'order' => $order->number]),
                    reference: $locked,
                    actor: $actor,
                );
            } elseif ($method === RefundMethod::Original) {
                $payment = Payment::query()
                    ->where('order_id', $order->id)
                    ->where('status', PaymentRecordStatus::Succeeded->value)
                    ->latest('id')
                    ->first();

                if ($payment === null || ! $this->payments->has($payment->gateway)) {
                    throw ValidationException::withMessages([
                        'refund_method' => __('Original payment transaction not available for gateway refund.'),
                    ]);
                }

                $result = $this->payments->driver($payment->gateway)->refund($payment, $refundAmount);
                if (! $result->isCompleted()) {
                    throw ValidationException::withMessages([
                        'refund_method' => $result->message ?? __('Gateway rejected automatic refund; choose wallet or manual instead.'),
                    ]);
                }

                $payload = is_array($payment->payload) ? $payment->payload : [];
                $payload['refunds'] = array_merge($payload['refunds'] ?? [], [[
                    'refund_number' => $locked->number,
                    'amount' => $refundAmount,
                    'gateway_reference' => $result->gatewayReference,
                    'refunded_at' => now()->toIso8601String(),
                ]]);
                $totalRefundedOnOrder = round((float) $order->refunded_total + $refundAmount, 2);

                $payment->forceFill([
                    'payload' => $payload,
                    'status' => $totalRefundedOnOrder >= (float) $payment->amount
                        ? PaymentRecordStatus::Refunded
                        : PaymentRecordStatus::Succeeded,
                ])->save();
            }

            if ($locked->vendor_id !== null && $vendorDebitAmount > 0) {
                $vendor = Vendor::query()->find($locked->vendor_id);
                if ($vendor !== null) {
                    $this->wallets->debitVendorForRefund(
                        vendor: $vendor,
                        amount: $vendorDebitAmount,
                        description: __('Refund debit :number for order :order', ['number' => $locked->number, 'order' => $order->number]),
                        reference: $locked,
                        actor: $actor,
                    );
                }
            }

            if ($commissionShare > 0) {
                $subOrder->forceFill([
                    'commission_total' => round(max(0.0, (float) $subOrder->commission_total - $commissionShare), 2),
                    'vendor_earning' => round(max(0.0, (float) $subOrder->vendor_earning - $vendorDebitAmount), 2),
                ])->save();
            }

            $item->forceFill([
                'refunded_qty' => min((int) $item->qty, (int) $item->refunded_qty + (int) $locked->qty),
            ])->save();

            if ($restock) {
                $this->stock->restore(
                    productId: (int) $item->product_id,
                    variationId: $item->variation_id,
                    qty: (int) $locked->qty,
                    vendorId: $locked->vendor_id,
                    context: ['refund_id' => $locked->id, 'refund_number' => $locked->number],
                );
            }

            $newRefundedTotal = round((float) $order->refunded_total + $refundAmount, 2);
            $newPaymentStatus = $newRefundedTotal >= (float) $order->grand_total
                ? PaymentStatus::Refunded
                : PaymentStatus::PartiallyRefunded;

            $order->forceFill([
                'refunded_total' => $newRefundedTotal,
                'payment_status' => $newPaymentStatus,
            ])->save();

            $locked->forceFill([
                'status' => RefundStatus::Refunded,
                'refund_method' => $method,
                'restock' => $restock,
                'processed_by' => $actor->id,
                'processed_at' => now(),
            ])->save();

            if ($note !== null && trim($note) !== '') {
                $this->addMessage($locked, $actor, trim($note));
            }

            return $locked;
        });

        $this->notifyProcessed($processed, $note);

        return $processed->fresh(['reason', 'order', 'subOrder', 'orderItem', 'user', 'vendor', 'messages']);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    protected function attachFiles(RefundMessage $message, array $files, User $uploader): void
    {
        if ($files === []) {
            return;
        }

        $mediaService = app(MediaService::class);
        $ids = [];
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $media = $mediaService->store($file, null, $uploader->id);
            $ids[] = $media->id;
        }

        if ($ids !== []) {
            $message->attachMedia($ids, 'attachments');
        }
    }

    protected function notifyRequested(Refund $refund): void
    {
        $refund->loadMissing(['order', 'user', 'vendor', 'reason']);
        $data = [
            'refund_number' => $refund->number,
            'order_number' => (string) ($refund->order?->number ?? ''),
            'customer_name' => (string) ($refund->user?->name ?? 'Customer'),
            'amount' => number_format((float) $refund->amount, 2),
            'currency' => (string) ($refund->order?->currency ?? setting('general.default_currency', 'BDT')),
            'reason' => (string) ($refund->reason?->name ?? ''),
            'refund_url' => route('account.refunds.show', $refund->number),
        ];

        if ($refund->user !== null) {
            $this->notifications->dispatch('refund_requested', NotificationAudience::Customer, $refund->user, $data);
        }

        $vendorOwner = $refund->vendor?->ownerUser();
        if ($vendorOwner !== null) {
            $this->notifications->dispatch('refund_requested', NotificationAudience::Vendor, $vendorOwner, [
                ...$data,
                'refund_url' => route('vendor.refunds.show', $refund->number),
            ]);
        }

        $this->notifications->dispatch('refund_requested', NotificationAudience::Admin, $this->notifications->adminRecipients(), [
            ...$data,
            'refund_url' => route('admin.refunds.edit', $refund->number),
        ]);
    }

    protected function notifyProcessed(Refund $refund, ?string $note): void
    {
        $refund->loadMissing(['order', 'user', 'vendor']);
        $data = [
            'refund_number' => $refund->number,
            'order_number' => (string) ($refund->order?->number ?? ''),
            'customer_name' => (string) ($refund->user?->name ?? 'Customer'),
            'amount' => number_format((float) $refund->amount, 2),
            'currency' => (string) ($refund->order?->currency ?? setting('general.default_currency', 'BDT')),
            'status' => $refund->status->label(),
            'note' => (string) ($note ?? ''),
            'refund_url' => route('account.refunds.show', $refund->number),
        ];

        if ($refund->user !== null) {
            $this->notifications->dispatch('refund_processed', NotificationAudience::Customer, $refund->user, $data);
        }

        $vendorOwner = $refund->vendor?->ownerUser();
        if ($vendorOwner !== null) {
            $this->notifications->dispatch('refund_processed', NotificationAudience::Vendor, $vendorOwner, [
                ...$data,
                'refund_url' => route('vendor.refunds.show', $refund->number),
            ]);
        }
    }
}
