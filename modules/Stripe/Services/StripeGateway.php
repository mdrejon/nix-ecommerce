<?php

namespace Modules\Stripe\Services;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentSignatureException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StripeGateway implements PaymentGateway
{
    public const CODE = 'stripe';

    public const API_BASE = 'https://api.stripe.com/v1';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'Stripe';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array
    {
        return [
            ['key' => 'publishable_key', 'label' => 'Publishable Key', 'type' => 'text', 'required' => true],
            ['key' => 'secret_key', 'label' => 'Secret Key', 'type' => 'password', 'required' => true],
            ['key' => 'webhook_secret', 'label' => 'Webhook Signing Secret', 'type' => 'password', 'required' => true],
        ];
    }

    public function isAvailable(Order $order): bool
    {
        $creds = app(PaymentManager::class)->credentialsFor(self::CODE);

        return is_string($creds['secret_key'] ?? null) && trim((string) $creds['secret_key']) !== '';
    }

    public function initiate(Order $order): PaymentResult
    {
        $secretKey = $this->secretKey();
        if ($secretKey === '') {
            return PaymentResult::failed(__('Stripe secret key is not configured.'));
        }

        $unitAmount = (int) round((float) $order->grand_total * max(0.000001, (float) $order->exchange_rate) * 100);
        $callbackBase = route('payment.callback', ['gateway' => self::CODE]);

        $response = Http::withToken($secretKey)
            ->asForm()
            ->post(self::API_BASE.'/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $callbackBase.'?status=success&session_id={CHECKOUT_SESSION_ID}&order='.$order->number,
                'cancel_url' => $callbackBase.'?status=cancel&session_id={CHECKOUT_SESSION_ID}&order='.$order->number,
                'client_reference_id' => $order->number,
                'metadata[order_number]' => $order->number,
                'line_items[0][price_data][currency]' => strtolower((string) $order->currency),
                'line_items[0][price_data][product_data][name]' => __('Order :number', ['number' => $order->number]),
                'line_items[0][price_data][unit_amount]' => max(1, $unitAmount),
                'line_items[0][quantity]' => 1,
            ]);

        if (! $response->successful()) {
            return PaymentResult::failed(
                message: (string) ($response->json('error.message') ?? __('Failed to create Stripe Checkout session.')),
                orderNumber: $order->number,
                payload: ['http_status' => $response->status()],
            );
        }

        $session = $response->json();
        $sessionId = (string) ($session['id'] ?? '');
        $url = (string) ($session['url'] ?? '');

        if ($sessionId === '' || $url === '') {
            return PaymentResult::failed(__('Invalid Stripe session response.'), orderNumber: $order->number);
        }

        return PaymentResult::redirect(
            redirectUrl: $url,
            gatewayReference: $sessionId,
            orderNumber: $order->number,
            payload: ['session_id' => $sessionId],
        );
    }

    public function handleCallback(Request $request): PaymentResult
    {
        $status = (string) $request->query('status', '');
        $sessionId = trim((string) $request->query('session_id', ''));
        $orderNumber = $request->query('order');
        $orderNumber = is_string($orderNumber) && $orderNumber !== '' ? $orderNumber : null;

        if ($status === 'cancel' || $sessionId === '') {
            return PaymentResult::failed(
                message: __('Stripe payment was cancelled.'),
                gatewayReference: $sessionId !== '' ? $sessionId : null,
                orderNumber: $orderNumber,
            );
        }

        return $this->verifyCheckoutSession($sessionId, $orderNumber);
    }

    public function handleWebhook(Request $request): PaymentResult
    {
        $webhookSecret = (string) ($this->credentials()['webhook_secret'] ?? '');
        $signatureHeader = (string) $request->header('Stripe-Signature', '');
        $rawBody = (string) $request->getContent();

        if (! $this->verifyStripeSignature($rawBody, $signatureHeader, $webhookSecret)) {
            throw new PaymentSignatureException('Invalid Stripe webhook signature.');
        }

        $event = json_decode($rawBody, true);
        if (! is_array($event)) {
            throw new PaymentSignatureException('Malformed Stripe webhook payload.');
        }

        $type = (string) ($event['type'] ?? '');
        $object = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
        $sessionId = (string) ($object['id'] ?? '');
        $orderNumber = $object['client_reference_id'] ?? ($object['metadata']['order_number'] ?? null);
        $orderNumber = is_string($orderNumber) && $orderNumber !== '' ? $orderNumber : null;

        if ($type === 'checkout.session.completed' && $sessionId !== '') {
            return $this->verifyCheckoutSession($sessionId, $orderNumber);
        }

        if (in_array($type, ['checkout.session.expired', 'payment_intent.payment_failed'], true)) {
            return PaymentResult::failed(
                message: (string) ($object['last_payment_error']['message'] ?? __('Stripe payment failed or expired.')),
                gatewayReference: $sessionId !== '' ? $sessionId : null,
                orderNumber: $orderNumber,
            );
        }

        return PaymentResult::pending(
            gatewayReference: $sessionId !== '' ? $sessionId : null,
            orderNumber: $orderNumber,
            message: __('Stripe webhook event ignored.'),
        );
    }

    public function refund(Payment $payment, float $amount): PaymentResult
    {
        $secretKey = $this->secretKey();
        if ($secretKey === '') {
            return PaymentResult::failed(__('Stripe secret key is not configured.'));
        }

        $paymentIntent = $payment->payload['payment_intent'] ?? null;
        if (! is_string($paymentIntent) || $paymentIntent === '') {
            $sessionId = (string) ($payment->gateway_reference ?? '');
            if ($sessionId !== '') {
                $sessionRes = Http::withToken($secretKey)->get(self::API_BASE."/checkout/sessions/{$sessionId}");
                if ($sessionRes->successful()) {
                    $paymentIntent = $sessionRes->json('payment_intent');
                }
            }
        }

        if (! is_string($paymentIntent) || $paymentIntent === '') {
            return PaymentResult::failed(__('Stripe payment_intent missing for refund.'));
        }

        $refundRes = Http::withToken($secretKey)
            ->asForm()
            ->post(self::API_BASE.'/refunds', [
                'payment_intent' => $paymentIntent,
                'amount' => max(1, (int) round($amount * 100)),
            ]);

        if (! $refundRes->successful()) {
            return PaymentResult::failed((string) ($refundRes->json('error.message') ?? __('Stripe refund failed.')));
        }

        return PaymentResult::completed(
            gatewayReference: (string) $refundRes->json('id'),
            orderNumber: $payment->order?->number,
            amountCharged: $amount,
            payload: ['refund_id' => $refundRes->json('id')],
        );
    }

    protected function verifyCheckoutSession(string $sessionId, ?string $fallbackOrderNumber = null): PaymentResult
    {
        $secretKey = $this->secretKey();
        if ($secretKey === '') {
            return PaymentResult::failed(__('Stripe secret key is not configured.'), gatewayReference: $sessionId, orderNumber: $fallbackOrderNumber);
        }

        $response = Http::withToken($secretKey)->get(self::API_BASE."/checkout/sessions/{$sessionId}");
        if (! $response->successful()) {
            return PaymentResult::failed(
                message: __('Unable to verify Stripe Checkout session.'),
                gatewayReference: $sessionId,
                orderNumber: $fallbackOrderNumber,
            );
        }

        $session = $response->json();
        $resolvedOrderNumber = $session['client_reference_id']
            ?? ($session['metadata']['order_number'] ?? $fallbackOrderNumber);
        $resolvedOrderNumber = is_string($resolvedOrderNumber) && $resolvedOrderNumber !== '' ? $resolvedOrderNumber : null;

        if (($session['payment_status'] ?? '') !== 'paid') {
            return PaymentResult::failed(
                message: __('Stripe Checkout session is not paid.'),
                gatewayReference: $sessionId,
                orderNumber: $resolvedOrderNumber,
                payload: ['payment_status' => $session['payment_status'] ?? null],
            );
        }

        return PaymentResult::completed(
            gatewayReference: $sessionId,
            orderNumber: $resolvedOrderNumber,
            amountCharged: isset($session['amount_total']) ? round(((float) $session['amount_total']) / 100, 2) : null,
            payload: [
                'payment_intent' => $session['payment_intent'] ?? null,
                'verified_via_api' => true,
            ],
        );
    }

    protected function verifyStripeSignature(string $rawBody, string $header, string $secret): bool
    {
        if ($header === '' || $secret === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            if (! str_contains($part, '=')) {
                continue;
            }
            [$k, $v] = explode('=', trim($part), 2);
            if ($k === 't') {
                $timestamp = $v;
            } elseif ($k === 'v1') {
                $signatures[] = $v;
            }
        }

        if ($timestamp === null || $signatures === []) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);

        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(): array
    {
        return app(PaymentManager::class)->credentialsFor(self::CODE);
    }

    protected function secretKey(): string
    {
        return trim((string) ($this->credentials()['secret_key'] ?? ''));
    }
}
