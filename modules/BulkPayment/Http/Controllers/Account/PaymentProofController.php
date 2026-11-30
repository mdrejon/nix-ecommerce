<?php

namespace Modules\BulkPayment\Http\Controllers\Account;

use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Payment;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\BulkPayment\Services\BankTransferGateway;
use Modules\MediaManager\Models\Media;
use Modules\MediaManager\Services\MediaService;

class PaymentProofController extends Controller
{
    public function __construct(
        protected MediaService $media,
        protected BankTransferGateway $gateway,
        protected SettingsRepository $settings,
    ) {}

    public function store(Request $request, string $number): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($this->gateway->isPermittedForUser($user), 403);

        $order = Order::query()->where('number', $number)->firstOrFail();
        abort_unless($order->user_id !== null && (int) $order->user_id === (int) $user->id, 403);

        if ($order->payment_status === PaymentStatus::Paid) {
            return back()->with('error', __('Order is already paid.'));
        }

        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:191'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $uploadedMedia = $this->media->store($request->file('proof'), userId: $user->id, disk: 'local');

        DB::transaction(function () use ($order, $user, $validated, $uploadedMedia): void {
            $this->recordOrderProof($order, $user, $validated, $uploadedMedia);
        });

        return back()->with('success', __('Payment proof submitted for verification.'));
    }

    public function bulkPay(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($this->gateway->isPermittedForUser($user), 403);

        $bulkCountLimit = (int) $this->settings->get('order.bulk_pay_count', 1);
        abort_if($bulkCountLimit <= 1, 403);

        $validated = $request->validate([
            'order_numbers' => ['required', 'array', 'min:1', 'max:'.$bulkCountLimit],
            'order_numbers.*' => ['required', 'string', 'max:40'],
            'reference' => ['required', 'string', 'max:191'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $numbers = array_values(array_unique($validated['order_numbers']));

        $orders = Order::query()
            ->whereIn('number', $numbers)
            ->where('user_id', $user->id)
            ->where('payment_status', '!=', PaymentStatus::Paid->value)
            ->get();

        if ($orders->count() !== count($numbers)) {
            abort(422, __('One or more selected orders are invalid or already paid.'));
        }

        $uploadedMedia = $this->media->store($request->file('proof'), userId: $user->id, disk: 'local');

        DB::transaction(function () use ($orders, $user, $validated, $uploadedMedia, $numbers): void {
            foreach ($orders as $order) {
                $this->recordOrderProof($order, $user, $validated, $uploadedMedia, $numbers);
            }
        });

        return back()->with('success', __('Bulk payment proof submitted for :count orders.', ['count' => $orders->count()]));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $bulkOrderNumbers
     */
    protected function recordOrderProof(
        Order $order,
        User $user,
        array $validated,
        Media $uploadedMedia,
        array $bulkOrderNumbers = [],
    ): void {
        $order->attachMedia($uploadedMedia->id, 'proof');

        if ($order->payment_method !== BankTransferGateway::CODE) {
            $order->forceFill(['payment_method' => BankTransferGateway::CODE])->save();
        }

        $payment = Payment::query()
            ->where('order_id', $order->id)
            ->where('gateway', BankTransferGateway::CODE)
            ->where('status', PaymentRecordStatus::Pending->value)
            ->latest('id')
            ->first();

        $payload = [
            'reference' => $validated['reference'],
            'proof_media_id' => $uploadedMedia->id,
            'note' => $validated['note'] ?? null,
            'verification_status' => 'pending',
            'submitted_at' => now()->toIso8601String(),
        ];

        if ($bulkOrderNumbers !== []) {
            $payload['bulk_order_numbers'] = $bulkOrderNumbers;
        }

        if ($payment === null) {
            Payment::query()->create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'gateway' => BankTransferGateway::CODE,
                'gateway_reference' => $validated['reference'],
                'amount' => $order->grand_total,
                'currency' => $order->currency,
                'amount_charged' => $order->grand_total,
                'status' => PaymentRecordStatus::Pending,
                'payload' => $payload,
            ]);
        } else {
            $payment->forceFill([
                'gateway_reference' => $validated['reference'],
                'payload' => array_merge((array) ($payment->payload ?? []), $payload),
            ])->save();
        }

        OrderNote::query()->create([
            'order_id' => $order->id,
            'user_id' => $user->id,
            'note' => __('Customer uploaded payment proof (Ref: :ref).', ['ref' => $validated['reference']]),
            'is_customer_visible' => true,
        ]);
    }
}
