<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway as PaymentGatewayContract;
use App\Enums\OrderStatusType;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Events\Payments\PaymentSucceeded;
use App\Events\Payments\StandalonePaymentSucceeded;
use App\Models\DownloadPermission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductDownload;
use App\Models\User;
use App\Support\SchemaState;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PaymentManager
{
    /** @var array<string, PaymentGatewayContract> */
    protected array $gateways = [];

    /** @var array<string, string|null> */
    protected array $modules = [];

    public function register(PaymentGatewayContract $gateway, ?string $module = null): void
    {
        $code = $gateway->code();
        $this->gateways[$code] = $gateway;
        $this->modules[$code] = $module;
    }

    public function has(string $code): bool
    {
        return isset($this->gateways[$code]);
    }

    public function driver(string $code): PaymentGatewayContract
    {
        if (! isset($this->gateways[$code])) {
            throw new InvalidArgumentException("Payment gateway [{$code}] is not registered.");
        }

        return $this->gateways[$code];
    }

    /**
     * @return Collection<string, PaymentGatewayContract>
     */
    public function all(): Collection
    {
        return collect($this->gateways);
    }

    public function moduleOf(string $code): ?string
    {
        return $this->modules[$code] ?? null;
    }

    public function configFor(string $code): ?PaymentGateway
    {
        if (! SchemaState::hasTable('payment_gateways')) {
            return null;
        }

        return PaymentGateway::query()->where('code', $code)->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function credentialsFor(string $code): array
    {
        $config = $this->configFor($code);

        return is_array($config?->credentials) ? $config->credentials : [];
    }

    public function isEligibleForAmountAndRoles(?PaymentGateway $config, float $amount, ?User $user = null): bool
    {
        if ($config === null || ! $config->is_active) {
            return false;
        }

        if ($config->min_amount !== null && $amount < (float) $config->min_amount) {
            return false;
        }

        if ($config->max_amount !== null && $amount > (float) $config->max_amount) {
            return false;
        }

        $allowedRoles = array_values(array_filter((array) ($config->allowed_roles ?? [])));
        if ($allowedRoles !== []) {
            if ($user === null || ! $user->hasAnyRole($allowedRoles)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return active gateways filtered by min/max amount, user roles, and cart-level driver rules.
     *
     * @param  array<string, mixed>  $cartSummary
     * @return list<array<string, mixed>>
     */
    public function availableForCart(array $cartSummary, ?User $user = null): array
    {
        if (! SchemaState::hasTable('payment_gateways')) {
            return [];
        }

        $netAmount = max(0.0, (float) ($cartSummary['subtotal'] ?? 0) - (float) ($cartSummary['discount'] ?? 0));

        $productIds = [];
        foreach ($cartSummary['groups'] ?? [] as $group) {
            foreach ($group['items'] ?? [] as $line) {
                $pid = (int) ($line['product']['id'] ?? 0);
                if ($pid > 0) {
                    $productIds[] = $pid;
                }
            }
        }
        $products = $productIds !== []
            ? Product::query()->whereIn('id', array_values(array_unique($productIds)))->get(['id', 'is_virtual', 'is_downloadable', 'allow_cod'])->keyBy('id')
            : collect();

        return PaymentGateway::query()
            ->where('is_active', true)
            ->with('logo:id,disk,directory,filename')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(function (PaymentGateway $cfg) use ($netAmount, $user, $cartSummary, $products): bool {
                if (! $this->isEligibleForAmountAndRoles($cfg, $netAmount, $user)) {
                    return false;
                }

                if ($this->gateways !== [] && ! $this->has($cfg->code)) {
                    return false;
                }

                if ($this->has($cfg->code)) {
                    $driver = $this->driver($cfg->code);
                    if (method_exists($driver, 'isAvailableForCart') && ! $driver->isAvailableForCart($cartSummary, $products)) {
                        return false;
                    }
                }

                return true;
            })
            ->map(fn (PaymentGateway $cfg): array => [
                'id' => $cfg->id,
                'code' => $cfg->code,
                'name' => $cfg->name,
                'instructions' => $cfg->instructions,
                'logo_url' => $cfg->logo?->url,
                'is_sandbox' => (bool) $cfg->is_sandbox,
            ])
            ->values()
            ->all();
    }

    /**
     * Return active gateways filtered by min/max amount and user roles for checkout display.
     *
     * @return list<array<string, mixed>>
     */
    public function availableForAmount(float $amount, ?User $user = null): array
    {
        if (! SchemaState::hasTable('payment_gateways')) {
            return [];
        }

        return PaymentGateway::query()
            ->where('is_active', true)
            ->with('logo:id,disk,directory,filename')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn (PaymentGateway $cfg): bool => $this->isEligibleForAmountAndRoles($cfg, $amount, $user)
                && ($this->gateways === [] || $this->has($cfg->code)))
            ->map(fn (PaymentGateway $cfg): array => [
                'id' => $cfg->id,
                'code' => $cfg->code,
                'name' => $cfg->name,
                'instructions' => $cfg->instructions,
                'logo_url' => $cfg->logo?->url,
                'is_sandbox' => (bool) $cfg->is_sandbox,
            ])
            ->values()
            ->all();
    }

    /**
     * Return registered + active gateway drivers eligible for a placed order.
     *
     * @return Collection<int, PaymentGatewayContract>
     */
    public function availableForOrder(Order $order): Collection
    {
        if (! SchemaState::hasTable('payment_gateways')) {
            return collect();
        }

        $configs = PaymentGateway::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->keyBy('code');

        $order->loadMissing(['user', 'items.product']);

        return $configs
            ->filter(function (PaymentGateway $cfg) use ($order): bool {
                if (! $this->has($cfg->code)) {
                    return false;
                }

                if (! $this->isEligibleForAmountAndRoles($cfg, (float) $order->grand_total, $order->user)) {
                    return false;
                }

                return $this->driver($cfg->code)->isAvailable($order);
            })
            ->map(fn (PaymentGateway $cfg): PaymentGatewayContract => $this->driver($cfg->code))
            ->values();
    }

    public function initiate(Order $order, string $code): PaymentResult
    {
        if (! $this->has($code)) {
            throw ValidationException::withMessages([
                'payment_method' => __('The selected payment gateway is unavailable.'),
            ]);
        }

        $config = $this->configFor($code);
        $order->loadMissing(['user', 'items.product']);

        $driver = $this->driver($code);

        if (! $this->isEligibleForAmountAndRoles($config, (float) $order->grand_total, $order->user) || ! $driver->isAvailable($order)) {
            throw ValidationException::withMessages([
                'payment_method' => __('The selected payment gateway cannot be used for this order.'),
            ]);
        }

        $amountCharged = round((float) $order->grand_total * max(0.000001, (float) $order->exchange_rate), 2);

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'gateway' => $code,
            'amount' => $order->grand_total,
            'currency' => $order->currency,
            'amount_charged' => $amountCharged,
            'status' => PaymentRecordStatus::Pending,
        ]);

        if ($order->payment_method !== $code) {
            $order->forceFill(['payment_method' => $code])->save();
        }

        $order->setRelation('activePayment', $payment);

        $result = $driver->initiate($order);

        $payment->forceFill([
            'gateway_reference' => $result->gatewayReference ?? $payment->gateway_reference,
            'payload' => $result->payload !== [] ? $result->payload : $payment->payload,
        ])->save();

        if ($result->isCompleted()) {
            $this->markPaid(
                $order,
                $payment,
                $result->gatewayReference,
                $result->payload,
                $result->amountCharged
            );
        } elseif ($result->isFailed()) {
            $this->markFailed($order, $payment, $result->message ?? __('Payment failed.'));
        }

        return new PaymentResult(
            status: $result->status,
            redirectUrl: $result->redirectUrl,
            gatewayReference: $result->gatewayReference ?? $payment->gateway_reference,
            orderNumber: $result->orderNumber ?? $order->number,
            paymentId: $payment->id,
            message: $result->message,
            payload: $result->payload,
            amountCharged: $result->amountCharged,
        );
    }

    /**
     * @return array{order: ?Order, payment: ?Payment, result: PaymentResult}
     */
    public function handleCallback(string $code, Request $request): array
    {
        $driver = $this->driver($code);
        $result = $driver->handleCallback($request);

        return $this->reconcileResult($code, $result);
    }

    /**
     * @return array{order: ?Order, payment: ?Payment, result: PaymentResult}
     */
    public function handleWebhook(string $code, Request $request): array
    {
        $driver = $this->driver($code);
        $result = $driver->handleWebhook($request);

        return $this->reconcileResult($code, $result);
    }

    /**
     * @return array{order: ?Order, payment: ?Payment, result: PaymentResult}
     */
    public function reconcileResult(string $code, PaymentResult $result): array
    {
        $payment = null;
        $order = null;

        if ($result->paymentId !== null) {
            $payment = Payment::query()->find($result->paymentId);
        }

        if ($payment === null && is_string($result->gatewayReference) && $result->gatewayReference !== '') {
            $payment = Payment::query()
                ->where('gateway', $code)
                ->where('gateway_reference', $result->gatewayReference)
                ->latest('id')
                ->first();
        }

        if ($result->orderNumber !== null) {
            $order = Order::query()->where('number', $result->orderNumber)->first();
        } elseif ($payment !== null) {
            $order = $payment->order;
        }

        if ($payment === null && $order !== null) {
            $payment = Payment::query()
                ->where('order_id', $order->id)
                ->where('gateway', $code)
                ->latest('id')
                ->first();

            if ($payment === null) {
                $payment = Payment::query()->create([
                    'order_id' => $order->id,
                    'user_id' => $order->user_id,
                    'gateway' => $code,
                    'gateway_reference' => $result->gatewayReference,
                    'amount' => $order->grand_total,
                    'currency' => $order->currency,
                    'amount_charged' => $result->amountCharged ?? $order->grand_total,
                    'status' => PaymentRecordStatus::Pending,
                ]);
            }
        }

        if ($order !== null && $payment !== null) {
            if ($result->isCompleted()) {
                $order = $this->markPaid(
                    $order,
                    $payment,
                    $result->gatewayReference,
                    $result->payload,
                    $result->amountCharged
                );
            } elseif ($result->isFailed()) {
                $order = $this->markFailed($order, $payment, $result->message ?? __('Payment failed.'));
            }
        } elseif ($order === null && $payment !== null) {
            if ($result->isCompleted()) {
                $payment = $this->markStandalonePaid(
                    $payment,
                    $result->gatewayReference,
                    $result->payload,
                    $result->amountCharged
                );
            } elseif ($result->isFailed()) {
                $payment = $this->markStandaloneFailed($payment, $result->message ?? __('Payment failed.'));
            }
        }

        return [
            'order' => $order,
            'payment' => $payment?->fresh(),
            'result' => $result,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function markPaid(
        Order $order,
        Payment $payment,
        ?string $gatewayReference = null,
        array $payload = [],
        ?float $amountCharged = null,
    ): Order {
        return DB::transaction(function () use ($order, $payment, $gatewayReference, $payload, $amountCharged): Order {
            $lockedOrder = Order::query()->where('id', $order->id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()->where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentRecordStatus::Succeeded && $lockedOrder->payment_status === PaymentStatus::Paid) {
                return $lockedOrder;
            }

            $lockedPayment->forceFill([
                'status' => PaymentRecordStatus::Succeeded,
                'gateway_reference' => $gatewayReference ?? $lockedPayment->gateway_reference,
                'amount_charged' => $amountCharged ?? $lockedPayment->amount_charged,
                'payload' => $payload !== [] ? array_merge((array) ($lockedPayment->payload ?? []), $payload) : $lockedPayment->payload,
                'paid_at' => $lockedPayment->paid_at ?? now(),
                'failure_reason' => null,
            ])->save();

            $lockedOrder->forceFill([
                'payment_status' => PaymentStatus::Paid,
                'paid_total' => $lockedOrder->grand_total,
                'paid_at' => $lockedOrder->paid_at ?? now(),
            ])->save();

            $this->advancePendingOrderToProcessing($lockedOrder);
            $this->grantDownloadPermissions($lockedOrder);

            PaymentSucceeded::dispatch($lockedOrder, $lockedPayment);

            return $lockedOrder->fresh(['subOrders', 'items', 'payments', 'status']);
        });
    }

    public function markFailed(Order $order, Payment $payment, string $reason): Order
    {
        return DB::transaction(function () use ($order, $payment, $reason): Order {
            $lockedOrder = Order::query()->where('id', $order->id)->lockForUpdate()->firstOrFail();
            $lockedPayment = Payment::query()->where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== PaymentRecordStatus::Succeeded) {
                $lockedPayment->forceFill([
                    'status' => PaymentRecordStatus::Failed,
                    'failure_reason' => $reason,
                ])->save();
            }

            if ($lockedOrder->payment_status === PaymentStatus::Unpaid) {
                $lockedOrder->forceFill([
                    'payment_status' => PaymentStatus::Failed,
                ])->save();
            }

            return $lockedOrder->fresh();
        });
    }

    /**
     * Initiate a gateway payment not tied to an e-commerce order (e.g. vendor subscriptions).
     *
     * @param  array<string, mixed>  $payload
     * @return array{payment: Payment, result: PaymentResult}
     */
    public function initiateStandalone(
        User $user,
        string $code,
        float $amount,
        string $currency,
        string $referenceNumber,
        array $payload = [],
    ): array {
        if (! $this->has($code)) {
            throw ValidationException::withMessages([
                'payment_method' => __('The selected payment gateway is unavailable.'),
            ]);
        }

        $config = $this->configFor($code);
        $driver = $this->driver($code);

        if (! $this->isEligibleForAmountAndRoles($config, $amount, $user)) {
            throw ValidationException::withMessages([
                'payment_method' => __('The selected payment gateway cannot be used for this amount.'),
            ]);
        }

        $payment = Payment::query()->create([
            'order_id' => null,
            'user_id' => $user->id,
            'gateway' => $code,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'amount_charged' => $amount,
            'status' => PaymentRecordStatus::Pending,
            'payload' => $payload,
        ]);

        $syntheticOrder = new Order([
            'number' => $referenceNumber,
            'user_id' => $user->id,
            'grand_total' => $amount,
            'currency' => strtoupper($currency),
            'exchange_rate' => 1.0,
            'payment_method' => $code,
        ]);
        $syntheticOrder->setRelation('user', $user);
        $syntheticOrder->setRelation('activePayment', $payment);

        $result = $driver->initiate($syntheticOrder);

        $payment->forceFill([
            'gateway_reference' => $result->gatewayReference ?? $payment->gateway_reference,
            'payload' => $result->payload !== [] ? array_merge($payload, $result->payload) : $payment->payload,
        ])->save();

        if ($result->isCompleted()) {
            $payment = $this->markStandalonePaid(
                $payment,
                $result->gatewayReference,
                $result->payload,
                $result->amountCharged
            );
        } elseif ($result->isFailed()) {
            $payment = $this->markStandaloneFailed($payment, $result->message ?? __('Payment failed.'));
        }

        return [
            'payment' => $payment->fresh(),
            'result' => new PaymentResult(
                status: $result->status,
                redirectUrl: $result->redirectUrl,
                gatewayReference: $result->gatewayReference ?? $payment->gateway_reference,
                orderNumber: $result->orderNumber ?? $referenceNumber,
                paymentId: $payment->id,
                message: $result->message,
                payload: $result->payload,
                amountCharged: $result->amountCharged,
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function markStandalonePaid(
        Payment $payment,
        ?string $gatewayReference = null,
        array $payload = [],
        ?float $amountCharged = null,
    ): Payment {
        return DB::transaction(function () use ($payment, $gatewayReference, $payload, $amountCharged): Payment {
            $lockedPayment = Payment::query()->where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status === PaymentRecordStatus::Succeeded) {
                return $lockedPayment;
            }

            $lockedPayment->forceFill([
                'status' => PaymentRecordStatus::Succeeded,
                'gateway_reference' => $gatewayReference ?? $lockedPayment->gateway_reference,
                'amount_charged' => $amountCharged ?? $lockedPayment->amount_charged,
                'payload' => $payload !== [] ? array_merge((array) ($lockedPayment->payload ?? []), $payload) : $lockedPayment->payload,
                'paid_at' => $lockedPayment->paid_at ?? now(),
                'failure_reason' => null,
            ])->save();

            StandalonePaymentSucceeded::dispatch($lockedPayment);

            return $lockedPayment->fresh();
        });
    }

    public function markStandaloneFailed(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason): Payment {
            $lockedPayment = Payment::query()->where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== PaymentRecordStatus::Succeeded) {
                $lockedPayment->forceFill([
                    'status' => PaymentRecordStatus::Failed,
                    'failure_reason' => $reason,
                ])->save();
            }

            return $lockedPayment->fresh();
        });
    }

    protected function advancePendingOrderToProcessing(Order $order): void
    {
        $order->loadMissing(['status', 'subOrders.status']);

        $processingStatus = OrderStatus::query()
            ->where('type', OrderStatusType::Processing)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->first();

        if ($processingStatus === null) {
            return;
        }

        if ($order->status?->type === OrderStatusType::Pending) {
            $fromStatusId = $order->order_status_id;
            $order->forceFill(['order_status_id' => $processingStatus->id])->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status_id' => $fromStatusId,
                'to_status_id' => $processingStatus->id,
                'note' => __('Payment confirmed; order moved to processing.'),
                'customer_notified' => false,
                'created_at' => now(),
            ]);
        }

        foreach ($order->subOrders as $subOrder) {
            if ($subOrder->status?->type === OrderStatusType::Pending) {
                $fromId = $subOrder->order_status_id;
                $subOrder->forceFill(['order_status_id' => $processingStatus->id])->save();

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'sub_order_id' => $subOrder->id,
                    'from_status_id' => $fromId,
                    'to_status_id' => $processingStatus->id,
                    'note' => __('Payment confirmed; sub-order moved to processing.'),
                    'customer_notified' => false,
                    'created_at' => now(),
                ]);
            }
        }
    }

    protected function grantDownloadPermissions(Order $order): void
    {
        if (! SchemaState::hasTable('download_permissions') || ! SchemaState::hasTable('product_downloads')) {
            return;
        }

        $order->loadMissing('items.product.downloads');

        foreach ($order->items as $item) {
            if (! $item->is_digital || $item->product === null) {
                continue;
            }

            /** @var OrderItem $item */
            $downloads = $item->product->downloads;
            if ($downloads->isEmpty()) {
                $downloads = ProductDownload::query()->where('product_id', $item->product_id)->get();
            }

            $limit = $item->product->download_limit;
            $expiryDays = $item->product->download_expiry_days;
            $expiresAt = $expiryDays !== null && $expiryDays > 0 ? now()->addDays((int) $expiryDays) : null;

            foreach ($downloads as $download) {
                $exists = DownloadPermission::query()
                    ->where('order_item_id', $item->id)
                    ->where('product_download_id', $download->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DownloadPermission::query()->create([
                    'order_item_id' => $item->id,
                    'user_id' => $order->user_id,
                    'product_download_id' => $download->id,
                    'token' => Str::random(40),
                    'downloads_remaining' => $limit !== null ? (int) $limit : null,
                    'download_count' => 0,
                    'expires_at' => $expiresAt,
                ]);
            }
        }
    }
}
