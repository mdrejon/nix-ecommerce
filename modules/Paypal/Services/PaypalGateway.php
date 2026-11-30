<?php

namespace Modules\Paypal\Services;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentSignatureException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaypalGateway implements PaymentGateway
{
    public const CODE = 'paypal';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'PayPal';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array
    {
        return [
            ['key' => 'client_id', 'label' => 'Client ID', 'type' => 'text', 'required' => true],
            ['key' => 'client_secret', 'label' => 'Client Secret', 'type' => 'password', 'required' => true],
            ['key' => 'webhook_id', 'label' => 'Webhook ID', 'type' => 'text', 'required' => false],
        ];
    }

    public function isAvailable(Order $order): bool
    {
        $creds = $this->credentials();

        return trim((string) ($creds['client_id'] ?? '')) !== ''
            && trim((string) ($creds['client_secret'] ?? '')) !== '';
    }

    public function initiate(Order $order): PaymentResult
    {
        $token = $this->accessToken();
        if ($token === null) {
            return PaymentResult::failed(__('Failed to authenticate with PayPal.'), orderNumber: $order->number);
        }

        $charged = round((float) $order->grand_total * max(0.000001, (float) $order->exchange_rate), 2);
        $callbackBase = route('payment.callback', ['gateway' => self::CODE]);

        $response = Http::withToken($token)
            ->acceptJson()
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'reference_id' => $order->number,
                        'custom_id' => $order->number,
                        'amount' => [
                            'currency_code' => strtoupper((string) $order->currency),
                            'value' => number_format($charged, 2, '.', ''),
                        ],
                    ],
                ],
                'application_context' => [
                    'return_url' => $callbackBase.'?status=success&order='.$order->number,
                    'cancel_url' => $callbackBase.'?status=cancel&order='.$order->number,
                ],
            ]);

        if (! $response->successful()) {
            return PaymentResult::failed(
                message: (string) ($response->json('message') ?? __('Failed to create PayPal order.')),
                orderNumber: $order->number,
                payload: ['http_status' => $response->status()],
            );
        }

        $data = $response->json();
        $paypalOrderId = (string) ($data['id'] ?? '');
        $approveUrl = collect($data['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? '';

        if ($paypalOrderId === '' || $approveUrl === '') {
            return PaymentResult::failed(__('PayPal approval link missing.'), orderNumber: $order->number);
        }

        return PaymentResult::redirect(
            redirectUrl: (string) $approveUrl,
            gatewayReference: $paypalOrderId,
            orderNumber: $order->number,
            payload: ['paypal_order_id' => $paypalOrderId],
        );
    }

    public function handleCallback(Request $request): PaymentResult
    {
        $status = (string) $request->query('status', '');
        $paypalOrderId = trim((string) ($request->query('token') ?: $request->query('order_id', '')));
        $orderNumber = $request->query('order');
        $orderNumber = is_string($orderNumber) && $orderNumber !== '' ? $orderNumber : null;

        if ($status === 'cancel' || $paypalOrderId === '') {
            return PaymentResult::failed(
                message: __('PayPal payment was cancelled.'),
                gatewayReference: $paypalOrderId !== '' ? $paypalOrderId : null,
                orderNumber: $orderNumber,
            );
        }

        $token = $this->accessToken();
        if ($token === null) {
            return PaymentResult::failed(
                message: __('Failed to authenticate with PayPal for capture.'),
                gatewayReference: $paypalOrderId,
                orderNumber: $orderNumber,
            );
        }

        $captureRes = Http::withToken($token)
            ->acceptJson()
            ->withBody('{}', 'application/json')
            ->post($this->baseUrl()."/v2/checkout/orders/{$paypalOrderId}/capture");

        if (! $captureRes->successful()) {
            return PaymentResult::failed(
                message: (string) ($captureRes->json('message') ?? __('PayPal capture failed or was declined.')),
                gatewayReference: $paypalOrderId,
                orderNumber: $orderNumber,
                payload: ['http_status' => $captureRes->status(), 'details' => $captureRes->json('details')],
            );
        }

        $body = $captureRes->json();
        $orderStatus = (string) ($body['status'] ?? '');
        $captureUnit = $body['purchase_units'][0]['payments']['captures'][0] ?? [];
        $captureStatus = (string) ($captureUnit['status'] ?? $orderStatus);
        $captureId = (string) ($captureUnit['id'] ?? '');
        $capturedAmount = isset($captureUnit['amount']['value']) ? (float) $captureUnit['amount']['value'] : null;

        if ($orderStatus !== 'COMPLETED' || $captureStatus !== 'COMPLETED') {
            return PaymentResult::failed(
                message: __('PayPal capture status is not completed (:status).', ['status' => $captureStatus ?: $orderStatus]),
                gatewayReference: $paypalOrderId,
                orderNumber: $orderNumber,
                payload: ['paypal_status' => $orderStatus, 'capture_status' => $captureStatus],
            );
        }

        return PaymentResult::completed(
            gatewayReference: $paypalOrderId,
            orderNumber: $orderNumber ?? ($body['purchase_units'][0]['custom_id'] ?? null),
            amountCharged: $capturedAmount,
            payload: [
                'capture_id' => $captureId,
                'capture_status' => $captureStatus,
            ],
        );
    }

    public function handleWebhook(Request $request): PaymentResult
    {
        $webhookId = trim((string) ($this->credentials()['webhook_id'] ?? ''));
        $transmissionSig = (string) $request->header('PAYPAL-TRANSMISSION-SIG', '');
        $transmissionId = (string) $request->header('PAYPAL-TRANSMISSION-ID', '');
        $transmissionTime = (string) $request->header('PAYPAL-TRANSMISSION-TIME', '');
        $certUrl = (string) $request->header('PAYPAL-CERT-URL', '');
        $authAlgo = (string) $request->header('PAYPAL-AUTH-ALGO', '');

        $event = json_decode((string) $request->getContent(), true);
        if (! is_array($event)) {
            throw new PaymentSignatureException('Malformed PayPal webhook payload.');
        }

        if ($webhookId === '' || $transmissionSig === '' || $transmissionId === '') {
            throw new PaymentSignatureException('Missing PayPal webhook verification headers.');
        }

        $token = $this->accessToken();
        if ($token === null) {
            throw new PaymentSignatureException('Unable to obtain PayPal access token for webhook verification.');
        }

        $verifyRes = Http::withToken($token)
            ->acceptJson()
            ->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
                'auth_algo' => $authAlgo,
                'cert_url' => $certUrl,
                'transmission_id' => $transmissionId,
                'transmission_sig' => $transmissionSig,
                'transmission_time' => $transmissionTime,
                'webhook_id' => $webhookId,
                'webhook_event' => $event,
            ]);

        if (! $verifyRes->successful() || $verifyRes->json('verification_status') !== 'SUCCESS') {
            throw new PaymentSignatureException('Invalid PayPal webhook signature.');
        }

        $eventType = (string) ($event['event_type'] ?? '');
        $resource = is_array($event['resource'] ?? null) ? $event['resource'] : [];
        $paypalOrderId = (string) ($resource['supplementary_data']['related_ids']['order_id'] ?? '');
        $orderNumber = $resource['custom_id'] ?? null;
        $orderNumber = is_string($orderNumber) && $orderNumber !== '' ? $orderNumber : null;

        if ($eventType === 'PAYMENT.CAPTURE.COMPLETED' && ($resource['status'] ?? '') === 'COMPLETED') {
            return PaymentResult::completed(
                gatewayReference: $paypalOrderId !== '' ? $paypalOrderId : ($resource['id'] ?? null),
                orderNumber: $orderNumber,
                amountCharged: isset($resource['amount']['value']) ? (float) $resource['amount']['value'] : null,
                payload: ['capture_id' => $resource['id'] ?? null],
            );
        }

        if ($eventType === 'PAYMENT.CAPTURE.DENIED' || $eventType === 'PAYMENT.CAPTURE.DECLINED') {
            return PaymentResult::failed(
                message: __('PayPal capture was declined.'),
                gatewayReference: $paypalOrderId !== '' ? $paypalOrderId : null,
                orderNumber: $orderNumber,
            );
        }

        return PaymentResult::pending(
            gatewayReference: $paypalOrderId !== '' ? $paypalOrderId : null,
            orderNumber: $orderNumber,
        );
    }

    public function refund(Payment $payment, float $amount): PaymentResult
    {
        $captureId = $payment->payload['capture_id'] ?? null;
        if (! is_string($captureId) || $captureId === '') {
            return PaymentResult::failed(__('PayPal capture ID missing for refund.'));
        }

        $token = $this->accessToken();
        if ($token === null) {
            return PaymentResult::failed(__('Failed to authenticate with PayPal for refund.'));
        }

        $res = Http::withToken($token)
            ->acceptJson()
            ->post($this->baseUrl()."/v2/payments/captures/{$captureId}/refund", [
                'amount' => [
                    'currency_code' => strtoupper((string) $payment->currency),
                    'value' => number_format($amount, 2, '.', ''),
                ],
            ]);

        if (! $res->successful() || ($res->json('status') ?? '') !== 'COMPLETED') {
            return PaymentResult::failed((string) ($res->json('message') ?? __('PayPal refund failed.')));
        }

        return PaymentResult::completed(
            gatewayReference: (string) $res->json('id'),
            orderNumber: $payment->order?->number,
            amountCharged: $amount,
            payload: ['refund_id' => $res->json('id')],
        );
    }

    protected function baseUrl(): string
    {
        $config = app(PaymentManager::class)->configFor(self::CODE);
        $isSandbox = $config?->is_sandbox ?? true;

        return $isSandbox ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    protected function accessToken(): ?string
    {
        $creds = $this->credentials();
        $clientId = trim((string) ($creds['client_id'] ?? ''));
        $clientSecret = trim((string) ($creds['client_secret'] ?? ''));

        if ($clientId === '' || $clientSecret === '') {
            return null;
        }

        $res = Http::withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->post($this->baseUrl().'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ]);

        if (! $res->successful()) {
            return null;
        }

        $token = $res->json('access_token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(): array
    {
        return app(PaymentManager::class)->credentialsFor(self::CODE);
    }
}
