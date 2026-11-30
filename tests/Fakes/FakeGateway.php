<?php

namespace Tests\Fakes;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentSignatureException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;

class FakeGateway implements PaymentGateway
{
    public bool $available = true;

    public string $mode = 'redirect';

    public function code(): string
    {
        return 'fake';
    }

    public function name(): string
    {
        return 'Fake Test Gateway';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'public_key', 'label' => 'Public Key', 'type' => 'text', 'required' => true],
            ['key' => 'webhook_secret', 'label' => 'Webhook Secret', 'type' => 'password', 'required' => true],
        ];
    }

    public function isAvailable(Order $order): bool
    {
        return $this->available;
    }

    public function initiate(Order $order): PaymentResult
    {
        if ($this->mode === 'completed') {
            return PaymentResult::completed(
                gatewayReference: 'FAKE-DONE-'.$order->number,
                orderNumber: $order->number,
                amountCharged: (float) $order->grand_total,
            );
        }

        if ($this->mode === 'pending') {
            return PaymentResult::pending(
                gatewayReference: 'FAKE-PEND-'.$order->number,
                orderNumber: $order->number,
            );
        }

        $ref = 'FAKE-REF-'.$order->number;

        return PaymentResult::redirect(
            redirectUrl: 'https://fake-gateway.test/pay?ref='.$ref,
            gatewayReference: $ref,
            orderNumber: $order->number,
            payload: ['initiated' => true],
        );
    }

    public function handleCallback(Request $request): PaymentResult
    {
        $status = (string) $request->query('status', 'success');
        $ref = (string) $request->query('ref', '');
        $orderNumber = $request->query('order');

        if ($status !== 'success') {
            return PaymentResult::failed(
                message: 'Payment cancelled by customer.',
                gatewayReference: $ref,
                orderNumber: is_string($orderNumber) ? $orderNumber : null,
            );
        }

        return PaymentResult::completed(
            gatewayReference: $ref,
            orderNumber: is_string($orderNumber) ? $orderNumber : null,
            payload: ['callback_verified' => true],
        );
    }

    public function handleWebhook(Request $request): PaymentResult
    {
        $credentials = app(PaymentManager::class)->credentialsFor($this->code());
        $expectedSecret = (string) ($credentials['webhook_secret'] ?? 'test-secret');
        $signature = (string) $request->header('X-Fake-Signature', '');

        if (! hash_equals($expectedSecret, $signature)) {
            throw new PaymentSignatureException('Invalid webhook signature.');
        }

        return PaymentResult::completed(
            gatewayReference: (string) $request->input('reference'),
            orderNumber: $request->input('order_number'),
            payload: ['webhook_verified' => true],
        );
    }

    public function refund(Payment $payment, float $amount): PaymentResult
    {
        return PaymentResult::completed(
            gatewayReference: 'REFUND-'.$payment->gateway_reference,
            orderNumber: $payment->order?->number,
            amountCharged: $amount,
        );
    }
}
