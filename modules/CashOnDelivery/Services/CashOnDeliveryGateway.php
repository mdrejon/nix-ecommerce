<?php

namespace Modules\CashOnDelivery\Services;

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatusType;
use App\Exceptions\PaymentSignatureException;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CashOnDeliveryGateway implements PaymentGateway
{
    public const CODE = 'cod';

    public function code(): string
    {
        return self::CODE;
    }

    public function name(): string
    {
        return 'Cash on Delivery';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array
    {
        return [
            ['key' => 'max_amount_override', 'label' => 'Max COD Order Amount Override', 'type' => 'text', 'required' => false],
        ];
    }

    public function isAvailable(Order $order): bool
    {
        $order->loadMissing('items.product');

        foreach ($order->items as $item) {
            if ($item->is_digital) {
                return false;
            }

            $product = $item->product;
            if ($product === null || $product->is_virtual || $product->is_downloadable || ! $product->allow_cod) {
                return false;
            }
        }

        return $this->withinMaxAmount((float) $order->grand_total);
    }

    /**
     * Cart-level check before an Order exists so checkout hides COD when any item disallows COD.
     *
     * @param  array<string, mixed>  $cartSummary
     * @param  Collection<int, Product>  $products
     */
    public function isAvailableForCart(array $cartSummary, Collection $products): bool
    {
        foreach ($cartSummary['groups'] ?? [] as $group) {
            foreach ($group['items'] ?? [] as $line) {
                $productId = (int) ($line['product']['id'] ?? 0);
                /** @var Product|null $product */
                $product = $products->get($productId);

                if ($product === null || $product->is_virtual || $product->is_downloadable || ! $product->allow_cod) {
                    return false;
                }
            }
        }

        $netTotal = max(0.0, (float) ($cartSummary['subtotal'] ?? 0) - (float) ($cartSummary['discount'] ?? 0));

        return $this->withinMaxAmount($netTotal);
    }

    public function initiate(Order $order): PaymentResult
    {
        $this->moveOrderToProcessingWithPaymentPending($order);

        return PaymentResult::pending(
            gatewayReference: 'COD-'.$order->number,
            orderNumber: $order->number,
            message: __('Order confirmed for Cash on Delivery. Pay upon delivery.'),
        );
    }

    public function handleCallback(Request $request): PaymentResult
    {
        return PaymentResult::failed(__('Cash on Delivery does not support online callbacks.'));
    }

    public function handleWebhook(Request $request): PaymentResult
    {
        throw new PaymentSignatureException('Cash on Delivery does not accept webhooks.');
    }

    public function refund(Payment $payment, float $amount): PaymentResult
    {
        return PaymentResult::completed(
            gatewayReference: 'COD-REFUND-'.($payment->gateway_reference ?? $payment->id),
            orderNumber: $payment->order?->number,
            amountCharged: $amount,
        );
    }

    protected function withinMaxAmount(float $amount): bool
    {
        $maxSetting = app(SettingsRepository::class)->get('order.cod_max_amount')
            ?? app(SettingsRepository::class)->get('payment.cod_max_amount');

        $creds = app(PaymentManager::class)->credentialsFor(self::CODE);
        $overrideMax = $creds['max_amount_override'] ?? null;

        $limit = is_numeric($overrideMax) ? (float) $overrideMax : (is_numeric($maxSetting) ? (float) $maxSetting : null);

        if ($limit !== null && $limit > 0 && $amount > $limit) {
            return false;
        }

        return true;
    }

    protected function moveOrderToProcessingWithPaymentPending(Order $order): void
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
            $fromId = $order->order_status_id;
            $order->forceFill(['order_status_id' => $processingStatus->id])->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status_id' => $fromId,
                'to_status_id' => $processingStatus->id,
                'note' => __('COD order placed; moved to processing with payment pending.'),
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
                    'note' => __('COD sub-order placed; moved to processing with payment pending.'),
                    'customer_notified' => false,
                    'created_at' => now(),
                ]);
            }
        }
    }
}
