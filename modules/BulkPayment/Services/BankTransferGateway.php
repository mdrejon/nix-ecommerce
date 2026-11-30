<?php

namespace Modules\BulkPayment\Services;

use App\Contracts\PaymentGateway;
use App\Exceptions\PaymentSignatureException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class BankTransferGateway implements PaymentGateway
{
    public const CODE = 'bank';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'Bank / Mobile Banking Transfer';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array
    {
        return [
            [
                'key' => 'bank_accounts',
                'label' => 'Bank / bKash / Nagad Account Instructions',
                'type' => 'textarea',
                'required' => true,
            ],
            [
                'key' => 'require_reference',
                'label' => 'Require Transaction Reference',
                'type' => 'checkbox',
                'required' => false,
            ],
        ];
    }

    public function isAvailable(Order $order): bool
    {
        return $this->isPermittedForUser($order->user);
    }

    /**
     * @param  array<string, mixed>  $cartSummary
     * @param  Collection<int, Product>  $products
     */
    public function isAvailableForCart(array $cartSummary, Collection $products): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $this->isPermittedForUser($user);
    }

    public function initiate(Order $order): PaymentResult
    {
        $config = app(PaymentManager::class)->configFor(self::CODE);
        $creds = is_array($config?->credentials) ? $config->credentials : [];

        return PaymentResult::pending(
            gatewayReference: 'BANK-'.$order->number,
            orderNumber: $order->number,
            message: __('Please transfer the order total and upload payment proof in your account.'),
            payload: [
                'instructions' => $config?->instructions ?? ($creds['bank_accounts'] ?? null),
                'verification_status' => 'awaiting_proof',
            ],
        );
    }

    public function handleCallback(Request $request): PaymentResult
    {
        return PaymentResult::failed(__('Manual bank transfer requires proof verification by an administrator.'));
    }

    public function handleWebhook(Request $request): PaymentResult
    {
        throw new PaymentSignatureException('Manual bank transfer does not accept webhooks.');
    }

    public function refund(Payment $payment, float $amount): PaymentResult
    {
        return PaymentResult::completed(
            gatewayReference: 'BANK-REFUND-'.($payment->gateway_reference ?? $payment->id),
            orderNumber: $payment->order?->number,
            amountCharged: $amount,
        );
    }

    public function isPermittedForUser(?User $user): bool
    {
        $settings = app(SettingsRepository::class);

        if ((bool) $settings->get('order.disable_bulk_payment', false)) {
            return false;
        }

        $allowedRoles = array_values(array_filter((array) $settings->get('order.bulk_payment_user_roles', [])));
        if ($allowedRoles !== []) {
            if ($user === null || ! $user->hasAnyRole($allowedRoles)) {
                return false;
            }
        }

        return true;
    }
}
