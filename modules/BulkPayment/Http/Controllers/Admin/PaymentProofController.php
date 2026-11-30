<?php

namespace Modules\BulkPayment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\BulkPayment\Notifications\PaymentProofStatusNotification;
use Modules\BulkPayment\Services\BankTransferGateway;

class PaymentProofController extends Controller
{
    public function __construct(protected PaymentManager $payments) {}

    public function approve(Request $request, string $number): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit') || $request->user()?->can('finance.edit'), 403);

        $order = Order::query()->where('number', $number)->with('user')->firstOrFail();

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', BankTransferGateway::CODE)
            ->latest('id')
            ->firstOrFail();

        $this->payments->markPaid(
            $order,
            $payment,
            $payment->gateway_reference,
            [
                'verification_status' => 'approved',
                'verified_by' => $request->user()?->id,
                'verified_at' => now()->toIso8601String(),
            ],
        );

        OrderNote::query()->create([
            'order_id' => $order->id,
            'user_id' => $request->user()?->id,
            'note' => __('Bank payment proof approved.'),
            'is_customer_visible' => true,
        ]);

        $order->user?->notify(new PaymentProofStatusNotification($order->fresh(), 'approved'));

        return back()->with('success', __('Payment proof approved and order marked paid.'));
    }

    public function reject(Request $request, string $number): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.edit') || $request->user()?->can('finance.edit'), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $order = Order::query()->where('number', $number)->with('user')->firstOrFail();

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', BankTransferGateway::CODE)
            ->latest('id')
            ->firstOrFail();

        $this->payments->markFailed($order, $payment, $validated['reason']);
        $payment->forceFill([
            'payload' => array_merge((array) ($payment->payload ?? []), [
                'verification_status' => 'rejected',
                'rejected_by' => $request->user()?->id,
                'rejected_at' => now()->toIso8601String(),
                'rejection_reason' => $validated['reason'],
            ]),
        ])->save();

        OrderNote::query()->create([
            'order_id' => $order->id,
            'user_id' => $request->user()?->id,
            'note' => __('Payment proof rejected: :reason', ['reason' => $validated['reason']]),
            'is_customer_visible' => true,
        ]);

        $order->user?->notify(new PaymentProofStatusNotification($order->fresh(), 'rejected', $validated['reason']));

        return back()->with('success', __('Payment proof rejected.'));
    }
}
