<?php

namespace Modules\Coinbase\Services;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentSignatureException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CoinbaseGateway implements PaymentGateway
{
    public const CODE = 'coinbase';

    private const API_BASE = 'https://api.commerce.coinbase.com';

    private const API_VERSION = '2018-03-22';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'Coinbase Commerce';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'password', 'required' => true],
            ['key' => 'webhook_secret', 'label' => 'Webhook Shared Secret', 'type' => 'password', 'required' => true],
        ];
    }

    public function isAvailable(Order $order): bool
    {
        $creds = $this->credentials();

        return trim((string) ($creds['api_key'] ?? '')) !== '';
    }

    public function initiate(Order $order): PaymentResult
    {
        $apiKey = trim((string) ($this->credentials()['api_key'] ?? ''));
        if ($apiKey === '') {
            return PaymentResult::failed(__('Coinbase Commerce API key is not configured.'), orderNumber: $order->number);
        }

        $charged = round((float) $order->grand_total * max(0.000001, (float) $order->exchange_rate), 2);
        $callbackBase = route('payment.callback', ['gateway' => self::CODE]);

        $response = Http::withHeaders([
            'X-CC-Api-Key' => $apiKey,
            'X-CC-Version' => self::API_VERSION,
        ])->acceptJson()->post(self::API_BASE.'/charges', [
            'name' => config('app.name', 'NIX eCommerce').' - '.$order->number,
            'description' => 'Order '.$order->number,
            'pricing_type' => 'fixed_price',
            'local_price' => [
                'amount' => number_format($charged, 2, '.', ''),
                'currency' => strtoupper((string) $order->currency),
            ],
            'metadata' => [
                'order_number' => $order->number,
                'order_id' => (string) $order->id,
            ],
            'redirect_url' => $callbackBase.'?status=success&order='.$order->number,
            'cancel_url' => $callbackBase.'?status=cancel&order='.$order->number,
        ]);

        if (! $response->successful()) {
            return PaymentResult::failed(
                message: (string) ($response->json('error.message') ?? __('Failed to create Coinbase Commerce charge.')),
                orderNumber: $order->number,
                payload: ['http_status' => $response->status()],
            );
        }

        $data = $response->json('data') ?? [];
        $chargeId = (string) ($data['id'] ?? $data['code'] ?? '');
        $hostedUrl = (string) ($data['hosted_url'] ?? '');

        if ($chargeId === '' || $hostedUrl === '') {
            return PaymentResult::failed(__('Coinbase Commerce hosted URL missing.'), orderNumber: $order->number);
        }

        return PaymentResult::redirect(
            redirectUrl: $hostedUrl,
            gatewayReference: $chargeId,
            orderNumber: $order->number,
            payload: [
                'charge_id' => $data['id'] ?? null,
                'charge_code' => $data['code'] ?? null,
            ],
        );
    }

    public function handleCallback(Request $request): PaymentResult
    {
        $status = (string) $request->query('status', '');
        $orderNumber = $request->query('order');
        $orderNumber = is_string($orderNumber) && $orderNumber !== '' ? $orderNumber : null;

        $chargeId = trim((string) ($request->query('charge_id') ?: $request->query('charge_code', '')));
        if ($chargeId === '' && $orderNumber !== null) {
            $chargeId = (string) (Payment::query()
                ->where('gateway', self::CODE)
                ->whereHas('order', fn ($q) => $q->where('number', $orderNumber))
                ->latest('id')
                ->value('gateway_reference') ?? '');
        }

        if ($status === 'cancel') {
            return PaymentResult::failed(
                message: __('Coinbase Commerce payment was cancelled.'),
                gatewayReference: $chargeId !== '' ? $chargeId : null,
                orderNumber: $orderNumber,
            );
        }

        $apiKey = trim((string) ($this->credentials()['api_key'] ?? ''));
        if ($chargeId === '' || $apiKey === '') {
            return PaymentResult::failed(
                message: __('Unable to verify Coinbase Commerce charge.'),
                gatewayReference: $chargeId !== '' ? $chargeId : null,
                orderNumber: $orderNumber,
            );
        }

        $res = Http::withHeaders([
            'X-CC-Api-Key' => $apiKey,
            'X-CC-Version' => self::API_VERSION,
        ])->acceptJson()->get(self::API_BASE."/charges/{$chargeId}");

        if (! $res->successful()) {
            return PaymentResult::failed(
                message: (string) ($res->json('error.message') ?? __('Failed to retrieve Coinbase Commerce charge.')),
                gatewayReference: $chargeId,
                orderNumber: $orderNumber,
            );
        }

        $data = $res->json('data') ?? [];

        return $this->resultFromChargeData(is_array($data) ? $data : [], $chargeId, $orderNumber);
    }

    public function handleWebhook(Request $request): PaymentResult
    {
        $secret = trim((string) ($this->credentials()['webhook_secret'] ?? ''));
        $signature = (string) $request->header('X-CC-Webhook-Signature', '');
        $payload = (string) $request->getContent();

        if ($secret === '' || $signature === '') {
            throw new PaymentSignatureException('Missing Coinbase Commerce webhook signature.');
        }

        $expected = hash_hmac('sha256', $payload, $secret);
        if (! hash_equals($expected, $signature)) {
            throw new PaymentSignatureException('Invalid Coinbase Commerce webhook signature.');
        }

        $decoded = json_decode($payload, true);
        if (! is_array($decoded) || ! is_array($decoded['event'] ?? null)) {
            throw new PaymentSignatureException('Malformed Coinbase Commerce webhook payload.');
        }

        $event = $decoded['event'];
        $eventType = (string) ($event['type'] ?? '');
        $data = is_array($event['data'] ?? null) ? $event['data'] : [];

        $chargeId = (string) ($data['id'] ?? $data['code'] ?? '');
        $orderNumber = $data['metadata']['order_number'] ?? null;
        $orderNumber = is_string($orderNumber) && $orderNumber !== '' ? $orderNumber : null;

        if (in_array($eventType, ['charge:confirmed', 'charge:resolved'], true)) {
            return PaymentResult::completed(
                gatewayReference: $chargeId !== '' ? $chargeId : null,
                orderNumber: $orderNumber,
                amountCharged: isset($data['pricing']['local']['amount']) ? (float) $data['pricing']['local']['amount'] : null,
                payload: ['event_type' => $eventType, 'charge_code' => $data['code'] ?? null],
            );
        }

        if ($eventType === 'charge:failed') {
            return PaymentResult::failed(
                message: __('Coinbase Commerce charge expired or failed.'),
                gatewayReference: $chargeId !== '' ? $chargeId : null,
                orderNumber: $orderNumber,
                payload: ['event_type' => $eventType],
            );
        }

        return PaymentResult::pending(
            gatewayReference: $chargeId !== '' ? $chargeId : null,
            orderNumber: $orderNumber,
            payload: ['event_type' => $eventType],
        );
    }

    public function refund(Payment $payment, float $amount): PaymentResult
    {
        return PaymentResult::failed(
            message: __('Coinbase Commerce does not support automated API refunds; issue the refund manually in wallet/store credit.'),
            gatewayReference: $payment->gateway_reference,
            orderNumber: $payment->order?->number,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resultFromChargeData(array $data, string $chargeId, ?string $orderNumber): PaymentResult
    {
        $resolvedOrderNumber = $orderNumber ?? (is_string($data['metadata']['order_number'] ?? null) ? $data['metadata']['order_number'] : null);
        $timeline = is_array($data['timeline'] ?? null) ? $data['timeline'] : [];
        $lastStep = end($timeline);
        $status = strtoupper((string) (is_array($lastStep) ? ($lastStep['status'] ?? '') : ''));
        $amount = isset($data['pricing']['local']['amount']) ? (float) $data['pricing']['local']['amount'] : null;

        if (in_array($status, ['COMPLETED', 'CONFIRMED', 'RESOLVED'], true)) {
            return PaymentResult::completed(
                gatewayReference: $chargeId,
                orderNumber: $resolvedOrderNumber,
                amountCharged: $amount,
                payload: ['charge_status' => $status, 'charge_code' => $data['code'] ?? null],
            );
        }

        if (in_array($status, ['EXPIRED', 'CANCELED', 'UNRESOLVED'], true)) {
            return PaymentResult::failed(
                message: __('Coinbase Commerce charge failed (:status).', ['status' => $status]),
                gatewayReference: $chargeId,
                orderNumber: $resolvedOrderNumber,
                payload: ['charge_status' => $status],
            );
        }

        return PaymentResult::pending(
            gatewayReference: $chargeId,
            orderNumber: $resolvedOrderNumber,
            payload: ['charge_status' => $status ?: 'NEW'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(): array
    {
        return app(PaymentManager::class)->credentialsFor(self::CODE);
    }
}
