<?php

namespace Modules\Inventory\Services;

use App\Contracts\StockKeeper;
use App\Enums\BackorderPolicy;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\StockStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Notifications\NotificationDispatcher;
use App\Support\Settings\SettingsRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\ProductStock;
use Modules\Inventory\Models\StockMovement;

class StockService implements StockKeeper
{
    public function __construct(
        protected SettingsRepository $settings,
        protected NotificationDispatcher $notifications,
    ) {}

    /**
     * Adjust stock at a specific location, record a movement, and sync product/variation totals.
     */
    public function adjust(
        Product|int $product,
        ProductVariation|int|null $variation,
        InventoryLocation|int $location,
        int $qtyChange,
        StockMovementType $type,
        ?Model $reference = null,
        ?string $note = null,
        ?int $userId = null,
        bool $allowNegativeOverride = false,
        ?string $overrideReferenceType = null,
        ?int $overrideReferenceId = null,
    ): StockMovement {
        return DB::transaction(function () use (
            $product,
            $variation,
            $location,
            $qtyChange,
            $type,
            $reference,
            $note,
            $userId,
            $allowNegativeOverride,
            $overrideReferenceType,
            $overrideReferenceId,
        ): StockMovement {
            $productId = $product instanceof Product ? $product->id : $product;
            $variationId = $variation instanceof ProductVariation ? $variation->id : $variation;
            $locationId = $location instanceof InventoryLocation ? $location->id : $location;

            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($productId);

            $lockedVariation = null;
            if ($variationId !== null) {
                $lockedVariation = ProductVariation::query()
                    ->where('product_id', $lockedProduct->id)
                    ->lockForUpdate()
                    ->findOrFail($variationId);
            }

            $lockedLocation = InventoryLocation::query()->findOrFail($locationId);

            if ((int) ($lockedProduct->vendor_id ?? 0) !== (int) ($lockedLocation->vendor_id ?? 0)) {
                throw ValidationException::withMessages([
                    'location_id' => __('Location does not belong to the product owner.'),
                ]);
            }

            $stock = $this->lockOrCreateStock($lockedProduct->id, $lockedVariation?->id, $lockedLocation->id);
            $newQty = (int) $stock->qty + $qtyChange;

            if ($qtyChange < 0 && $newQty < 0) {
                $allowNegative = $this->canGoNegative($lockedProduct, $type, $allowNegativeOverride);
                if (! $allowNegative) {
                    $errorKey = in_array($type, [StockMovementType::Sale, StockMovementType::PosSale], true)
                        ? 'cart'
                        : 'quantity';

                    throw ValidationException::withMessages([
                        $errorKey => __('Insufficient stock for :name at :location.', [
                            'name' => $lockedProduct->name,
                            'location' => $lockedLocation->name,
                        ]),
                    ]);
                }
            }

            $stock->forceFill(['qty' => $newQty])->save();

            $referenceType = $reference ? $reference->getMorphClass() : $overrideReferenceType;
            $referenceId = $reference ? $reference->getKey() : $overrideReferenceId;

            $movement = StockMovement::query()->create([
                'product_id' => $lockedProduct->id,
                'variation_id' => $lockedVariation?->id,
                'location_id' => $lockedLocation->id,
                'type' => $type,
                'qty_change' => $qtyChange,
                'qty_after' => $newQty,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note !== null ? mb_substr($note, 0, 255) : null,
                'user_id' => $userId ?? Auth::id(),
                'created_at' => now(),
            ]);

            $this->syncProductTotals($lockedProduct, $lockedVariation);

            if ($qtyChange < 0) {
                $this->maybeNotifyLowStock($lockedProduct, $lockedVariation);
            }

            return $movement;
        });
    }

    /**
     * Deduct stock for an order line inside a transaction (implements App\Contracts\StockKeeper).
     *
     * @param  array<string, mixed>  $context
     */
    public function deduct(int $productId, ?int $variationId, int $qty, ?int $vendorId = null, array $context = []): void
    {
        if ($qty <= 0) {
            return;
        }

        $product = Product::query()->lockForUpdate()->findOrFail($productId);

        if (! $product->manage_stock) {
            return;
        }

        $ownerVendorId = $product->vendor_id !== null ? (int) $product->vendor_id : $vendorId;
        $location = $this->resolveDeductionLocation($product->id, $variationId, $ownerVendorId, $context);

        $reference = ($context['reference'] ?? null) instanceof Model ? $context['reference'] : null;
        $movementType = ($context['movement_type'] ?? null) instanceof StockMovementType
            ? $context['movement_type']
            : StockMovementType::Sale;

        $note = isset($context['note'])
            ? (string) $context['note']
            : ($reference instanceof Order ? __('Order :number', ['number' => $reference->number]) : __('Order deduction'));

        $this->adjust(
            product: $product,
            variation: $variationId,
            location: $location,
            qtyChange: -$qty,
            type: $movementType,
            reference: $reference,
            note: $note,
            userId: isset($context['user_id']) ? (int) $context['user_id'] : null,
        );
    }

    /**
     * Restore stock (cancellation, timeout, or refund) inside a transaction (implements App\Contracts\StockKeeper).
     *
     * @param  array<string, mixed>  $context
     */
    public function restore(int $productId, ?int $variationId, int $qty, ?int $vendorId = null, array $context = []): void
    {
        if ($qty <= 0) {
            return;
        }

        $product = Product::query()->lockForUpdate()->find($productId);
        if ($product === null || ! $product->manage_stock) {
            return;
        }

        $ownerVendorId = $product->vendor_id !== null ? (int) $product->vendor_id : $vendorId;
        $reference = ($context['reference'] ?? null) instanceof Model ? $context['reference'] : null;
        $overrideType = null;
        $overrideId = null;

        if ($reference === null && ! empty($context['sub_order_id'])) {
            $reference = SubOrder::query()->find((int) $context['sub_order_id']);
        }

        if ($reference === null && ! empty($context['refund_id'])) {
            $refundClass = Relation::getMorphedModel('refund');
            if ($refundClass !== null && class_exists($refundClass)) {
                $reference = $refundClass::query()->find((int) $context['refund_id']);
            }
            if ($reference === null) {
                $overrideType = 'refund';
                $overrideId = (int) $context['refund_id'];
            }
        }

        $isReturn = ! empty($context['refund_id']) || ($context['reason'] ?? null) === 'sale_return';
        $type = $isReturn ? StockMovementType::SaleReturn : StockMovementType::CancelRestock;

        // Avoid inflating stock when cancelling an unpaid order whose stock was configured to reduce on payment
        if ($type === StockMovementType::CancelRestock && (string) $this->settings->get('inventory.reduce_stock_on', 'placed') === 'paid') {
            $orderId = $reference instanceof Order
                ? $reference->id
                : ($reference instanceof SubOrder ? $reference->order_id : null);

            if ($orderId !== null) {
                $wasDeducted = StockMovement::query()
                    ->where('product_id', $product->id)
                    ->when($variationId === null, fn ($q) => $q->whereNull('variation_id'), fn ($q) => $q->where('variation_id', $variationId))
                    ->where('reference_type', 'order')
                    ->where('reference_id', $orderId)
                    ->whereIn('type', [StockMovementType::Sale->value, StockMovementType::PosSale->value])
                    ->exists();

                if (! $wasDeducted) {
                    return;
                }
            }
        }

        $location = $this->resolveRestorationLocation($product->id, $variationId, $ownerVendorId, $reference, $context);

        $note = isset($context['note'])
            ? (string) $context['note']
            : ($isReturn
                ? __('Refund restock :number', ['number' => (string) ($context['refund_number'] ?? '')])
                : __('Order cancellation restock'));

        $this->adjust(
            product: $product,
            variation: $variationId,
            location: $location,
            qtyChange: $qty,
            type: $type,
            reference: $reference,
            note: trim($note),
            userId: isset($context['user_id']) ? (int) $context['user_id'] : null,
            overrideReferenceType: $overrideType,
            overrideReferenceId: $overrideId,
        );
    }

    /**
     * Ensure a default location exists for the given vendor (or in-house when null).
     */
    public function ensureDefaultLocation(?int $vendorId = null): InventoryLocation
    {
        if ($vendorId === null) {
            $configuredId = $this->settings->get('inventory.default_location_id');
            if ($configuredId !== null) {
                $configured = InventoryLocation::query()
                    ->whereNull('vendor_id')
                    ->where('id', (int) $configuredId)
                    ->first();
                if ($configured !== null) {
                    return $configured;
                }
            }
        }

        $existing = InventoryLocation::query()
            ->forVendor($vendorId)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            if (! $existing->is_default) {
                $existing->forceFill(['is_default' => true])->save();
            }

            if ($vendorId === null && $this->settings->get('inventory.default_location_id') === null) {
                $this->settings->set('inventory.default_location_id', $existing->id);
            }

            return $existing;
        }

        $name = 'Main Warehouse';
        if ($vendorId !== null) {
            $vendor = Vendor::query()->find($vendorId);
            if ($vendor !== null) {
                $name = trim($vendor->name).' Warehouse';
            }
        }

        $location = InventoryLocation::query()->create([
            'vendor_id' => $vendorId,
            'name' => mb_substr($name, 0, 150),
            'slug' => InventoryLocation::generateUniqueSlug($name, $vendorId),
            'is_default' => true,
            'is_active' => true,
        ]);

        if ($vendorId === null && $this->settings->get('inventory.default_location_id') === null) {
            $this->settings->set('inventory.default_location_id', $location->id);
        }

        return $location;
    }

    /**
     * Recalculate variation (when applicable) and product stock_qty + stock_status from product_stocks.
     */
    public function syncProductTotals(Product $product, ?ProductVariation $specificVariation = null): void
    {
        if ($specificVariation !== null) {
            $varTotal = (int) ProductStock::query()
                ->where('product_id', $product->id)
                ->where('variation_id', $specificVariation->id)
                ->sum('qty');

            $specificVariation->forceFill([
                'stock_qty' => $varTotal,
                'stock_status' => $this->resolveStockStatus($product, $varTotal),
            ])->saveQuietly();
        }

        $isVariable = $product->type === ProductType::Variable;

        if ($isVariable && $product->variations()->exists()) {
            if ($specificVariation === null) {
                $variations = $product->variations()->get();
                foreach ($variations as $variation) {
                    $varTotal = (int) ProductStock::query()
                        ->where('product_id', $product->id)
                        ->where('variation_id', $variation->id)
                        ->sum('qty');

                    $variation->forceFill([
                        'stock_qty' => $varTotal,
                        'stock_status' => $this->resolveStockStatus($product, $varTotal),
                    ])->saveQuietly();
                }
            }

            $productTotal = (int) ProductVariation::query()
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->sum('stock_qty');
        } else {
            $productTotal = (int) ProductStock::query()
                ->where('product_id', $product->id)
                ->whereNull('variation_id')
                ->sum('qty');
        }

        $product->forceFill([
            'stock_qty' => $productTotal,
            'stock_status' => $this->resolveStockStatus($product, $productTotal),
        ])->saveQuietly();
    }

    public function lockOrCreateStock(int $productId, ?int $variationId, int $locationId): ProductStock
    {
        $stock = ProductStock::query()
            ->where('product_id', $productId)
            ->when(
                $variationId === null,
                fn ($q) => $q->whereNull('variation_id'),
                fn ($q) => $q->where('variation_id', $variationId),
            )
            ->where('location_id', $locationId)
            ->lockForUpdate()
            ->first();

        if ($stock !== null) {
            return $stock;
        }

        return ProductStock::query()->create([
            'product_id' => $productId,
            'variation_id' => $variationId,
            'location_id' => $locationId,
            'qty' => 0,
            'reserved_qty' => 0,
        ]);
    }

    protected function canGoNegative(Product $product, StockMovementType $type, bool $override): bool
    {
        if ($override) {
            return true;
        }

        if ($type === StockMovementType::TransferOut) {
            return (bool) $this->settings->get('inventory.allow_negative', false);
        }

        if (in_array($type, [StockMovementType::Sale, StockMovementType::PosSale], true)) {
            return (bool) $this->settings->get('inventory.allow_negative', false)
                || $product->backorders !== BackorderPolicy::No;
        }

        return (bool) $this->settings->get('inventory.allow_negative', false);
    }

    protected function resolveStockStatus(Product $product, int $qty): StockStatus
    {
        if ($qty > 0) {
            return StockStatus::InStock;
        }

        return $product->backorders !== BackorderPolicy::No
            ? StockStatus::OnBackorder
            : StockStatus::OutOfStock;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function resolveDeductionLocation(int $productId, ?int $variationId, ?int $vendorId, array $context): InventoryLocation
    {
        if (! empty($context['location_id'])) {
            $explicit = InventoryLocation::query()
                ->forVendor($vendorId)
                ->find((int) $context['location_id']);

            if ($explicit !== null) {
                return $explicit;
            }
        }

        $strategy = (string) $this->settings->get('inventory.order_fulfill', 'default');

        if ($strategy === 'highest') {
            $highestStock = ProductStock::query()
                ->where('product_id', $productId)
                ->when(
                    $variationId === null,
                    fn ($q) => $q->whereNull('variation_id'),
                    fn ($q) => $q->where('variation_id', $variationId),
                )
                ->whereHas('location', fn ($q) => $q->forVendor($vendorId)->where('is_active', true))
                ->orderByDesc('qty')
                ->first();

            if ($highestStock !== null && $highestStock->location !== null) {
                return $highestStock->location;
            }
        }

        $default = InventoryLocation::query()
            ->forVendor($vendorId)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();

        return $default ?? $this->ensureDefaultLocation($vendorId);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function resolveRestorationLocation(
        int $productId,
        ?int $variationId,
        ?int $vendorId,
        ?Model $reference,
        array $context,
    ): InventoryLocation {
        if (! empty($context['location_id'])) {
            $explicit = InventoryLocation::query()
                ->forVendor($vendorId)
                ->find((int) $context['location_id']);

            if ($explicit !== null) {
                return $explicit;
            }
        }

        $orderId = $reference instanceof Order
            ? $reference->id
            : ($reference instanceof SubOrder ? $reference->order_id : null);

        if ($orderId !== null) {
            $saleMovement = StockMovement::query()
                ->where('product_id', $productId)
                ->when(
                    $variationId === null,
                    fn ($q) => $q->whereNull('variation_id'),
                    fn ($q) => $q->where('variation_id', $variationId),
                )
                ->where('reference_type', 'order')
                ->where('reference_id', $orderId)
                ->whereIn('type', [StockMovementType::Sale->value, StockMovementType::PosSale->value])
                ->latest('id')
                ->first();

            if ($saleMovement !== null && $saleMovement->location !== null) {
                return $saleMovement->location;
            }
        }

        return $this->ensureDefaultLocation($vendorId);
    }

    protected function maybeNotifyLowStock(Product $product, ?ProductVariation $variation): void
    {
        if (! (bool) $this->settings->get('product.notify_low_stock', true)) {
            return;
        }

        $threshold = (int) ($product->low_stock_threshold ?? $this->settings->get('product.stock_threshold', 5));
        $currentQty = $variation !== null ? (int) $variation->stock_qty : (int) $product->stock_qty;

        if ($currentQty > $threshold) {
            return;
        }

        $recipient = null;
        $vendorName = __('In-house');

        if ($product->vendor_id !== null) {
            $vendor = Vendor::query()->find($product->vendor_id);
            $vendorName = $vendor?->name ?? $vendorName;
            $recipient = $vendor?->ownerUser();
        } else {
            $recipient = User::query()->role(['super-admin', 'admin'])->first();
        }

        if ($recipient === null) {
            return;
        }

        $this->notifications->send('low_stock', $recipient, [
            'product_name' => $product->name,
            'sku' => $variation?->sku ?? $product->sku ?? '',
            'stock_qty' => (string) $currentQty,
            'vendor_name' => $vendorName,
            'product_url' => $product->vendor_id !== null
                ? route('vendor.inventory.index')
                : route('admin.inventory.index'),
        ]);
    }
}
