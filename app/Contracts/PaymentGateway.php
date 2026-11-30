<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentResult;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function code(): string;

    public function name(): string;

    /**
     * Schema describing the gateway's credential fields rendered dynamically in admin settings.
     *
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array;

    public function isAvailable(Order $order): bool;

    public function initiate(Order $order): PaymentResult;

    public function handleCallback(Request $request): PaymentResult;

    public function handleWebhook(Request $request): PaymentResult;

    public function refund(Payment $payment, float $amount): PaymentResult;
}
