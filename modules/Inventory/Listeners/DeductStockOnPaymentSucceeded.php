<?php

namespace Modules\Inventory\Listeners;

use App\Enums\StockMovementType;
use App\Events\Payments\PaymentSucceeded;
use App\Support\Settings\SettingsRepository;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Services\StockService;

class DeductStockOnPaymentSucceeded
{
    public function __construct(
        protected StockService $stockService,
        protected SettingsRepository $settings,
    ) {}

    public function handle(PaymentSucceeded $event): void
    {
        if ((string) $this->settings->get('inventory.reduce_stock_on', 'placed') !== 'paid') {
            return;
        }

        $order = $event->order;
        $alreadyDeducted = StockMovement::query()
            ->where('reference_type', 'order')
            ->where('reference_id', $order->id)
            ->whereIn('type', [StockMovementType::Sale->value, StockMovementType::PosSale->value])
            ->exists();

        if ($alreadyDeducted) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $this->stockService->deduct(
                productId: (int) $item->product_id,
                variationId: $item->variation_id !== null ? (int) $item->variation_id : null,
                qty: (int) $item->qty,
                vendorId: $item->vendor_id !== null ? (int) $item->vendor_id : null,
                context: ['reference' => $order],
            );
        }
    }
}
