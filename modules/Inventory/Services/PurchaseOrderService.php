<?php

namespace Modules\Inventory\Services;

use App\Enums\PaymentTerms;
use App\Enums\PurchaseStatus;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\PurchaseOrder;
use Modules\Inventory\Models\PurchaseOrderItem;
use Modules\Inventory\Models\Supplier;

class PurchaseOrderService
{
    public function __construct(
        protected StockService $stockService,
        protected SettingsRepository $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $vendorId = null, ?User $actor = null): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $vendorId, $actor): PurchaseOrder {
            $scopedVendorId = $vendorId ?? (isset($data['vendor_id']) && $data['vendor_id'] !== '' ? (int) $data['vendor_id'] : null);

            $supplier = Supplier::query()->findOrFail((int) $data['supplier_id']);
            $location = InventoryLocation::query()->findOrFail((int) $data['location_id']);

            $this->assertSameVendorScope($supplier->vendor_id, $scopedVendorId, 'supplier_id', __('Supplier does not belong to the selected owner.'));
            $this->assertSameVendorScope($location->vendor_id, $scopedVendorId, 'location_id', __('Location does not belong to the selected owner.'));

            $currency = (string) ($data['currency'] ?? $this->settings->get('general.default_currency', 'BDT'));
            $shippingAmount = round((float) ($data['shipping_amount'] ?? 0), 2);
            $status = isset($data['status']) && in_array($data['status'], [PurchaseStatus::Draft->value, PurchaseStatus::Ordered->value], true)
                ? PurchaseStatus::from((string) $data['status'])
                : PurchaseStatus::Draft;

            $po = PurchaseOrder::query()->create([
                'vendor_id' => $scopedVendorId,
                'supplier_id' => $supplier->id,
                'location_id' => $location->id,
                'number' => $this->generateUniqueNumber(),
                'status' => $status,
                'currency' => Str::upper(mb_substr($currency, 0, 3)),
                'payment_terms' => PaymentTerms::from((string) ($data['payment_terms'] ?? PaymentTerms::OnReceipt->value)),
                'purchase_date' => $data['purchase_date'] ?? now()->toDateString(),
                'arrival_date' => $data['arrival_date'] ?? null,
                'shipping_carrier' => $data['shipping_carrier'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'subtotal' => 0,
                'tax_total' => 0,
                'shipping_amount' => $shippingAmount,
                'grand_total' => $shippingAmount,
                'note' => $data['note'] ?? null,
                'created_by' => $actor?->id ?? (int) Auth::id(),
            ]);

            $this->syncItemsAndTotals($po, (array) ($data['items'] ?? []), $scopedVendorId, $shippingAmount);

            return $po->fresh(['supplier', 'location', 'vendor', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PurchaseOrder $po, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $data): PurchaseOrder {
            $locked = PurchaseOrder::query()->where('id', $po->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PurchaseStatus::Draft, PurchaseStatus::Ordered], true)) {
                throw ValidationException::withMessages([
                    'status' => __('Only draft or ordered purchase orders can be edited.'),
                ]);
            }

            $scopedVendorId = $locked->vendor_id !== null ? (int) $locked->vendor_id : null;
            $supplier = Supplier::query()->findOrFail((int) ($data['supplier_id'] ?? $locked->supplier_id));
            $location = InventoryLocation::query()->findOrFail((int) ($data['location_id'] ?? $locked->location_id));

            $this->assertSameVendorScope($supplier->vendor_id, $scopedVendorId, 'supplier_id', __('Supplier does not belong to the purchase order owner.'));
            $this->assertSameVendorScope($location->vendor_id, $scopedVendorId, 'location_id', __('Location does not belong to the purchase order owner.'));

            $shippingAmount = round((float) ($data['shipping_amount'] ?? $locked->shipping_amount), 2);

            $locked->forceFill([
                'supplier_id' => $supplier->id,
                'location_id' => $location->id,
                'payment_terms' => isset($data['payment_terms'])
                    ? PaymentTerms::from((string) $data['payment_terms'])
                    : $locked->payment_terms,
                'purchase_date' => $data['purchase_date'] ?? $locked->purchase_date,
                'arrival_date' => $data['arrival_date'] ?? $locked->arrival_date,
                'shipping_carrier' => $data['shipping_carrier'] ?? $locked->shipping_carrier,
                'tracking_number' => $data['tracking_number'] ?? $locked->tracking_number,
                'shipping_amount' => $shippingAmount,
                'note' => array_key_exists('note', $data) ? $data['note'] : $locked->note,
            ])->save();

            if (array_key_exists('items', $data)) {
                $locked->items()->delete();
                $this->syncItemsAndTotals($locked, (array) $data['items'], $scopedVendorId, $shippingAmount);
            } else {
                $locked->forceFill([
                    'grand_total' => round((float) $locked->subtotal + (float) $locked->tax_total + $shippingAmount, 2),
                ])->save();
            }

            return $locked->fresh(['supplier', 'location', 'vendor', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    public function markOrdered(PurchaseOrder $po): PurchaseOrder
    {
        return DB::transaction(function () use ($po): PurchaseOrder {
            $locked = PurchaseOrder::query()->where('id', $po->id)->withCount('items')->lockForUpdate()->firstOrFail();

            if ($locked->status !== PurchaseStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => __('Only draft purchase orders can be marked as ordered.'),
                ]);
            }

            if ($locked->items_count < 1) {
                throw ValidationException::withMessages([
                    'items' => __('Add at least one item before placing the purchase order.'),
                ]);
            }

            $locked->forceFill(['status' => PurchaseStatus::Ordered])->save();

            return $locked->fresh(['supplier', 'location', 'items.product', 'items.variation']);
        });
    }

    /**
     * Receive items partially or fully into the purchase order's target location.
     *
     * @param  array<int, array{purchase_order_item_id: int, receive_qty: int}>  $receiveItems
     */
    public function receive(PurchaseOrder $po, array $receiveItems, ?User $actor = null): PurchaseOrder
    {
        return DB::transaction(function () use ($po, $receiveItems, $actor): PurchaseOrder {
            $locked = PurchaseOrder::query()
                ->where('id', $po->id)
                ->with(['items', 'location'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [PurchaseStatus::Ordered, PurchaseStatus::PartiallyReceived], true)) {
                throw ValidationException::withMessages([
                    'status' => __('Only ordered or partially received purchase orders can receive stock.'),
                ]);
            }

            $itemsById = $locked->items->keyBy('id');
            $totalReceivedNow = 0;

            foreach ($receiveItems as $idx => $entry) {
                $itemId = (int) ($entry['purchase_order_item_id'] ?? 0);
                $receiveQty = (int) ($entry['receive_qty'] ?? 0);

                /** @var PurchaseOrderItem|null $item */
                $item = $itemsById->get($itemId);
                if ($item === null) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.purchase_order_item_id" => __('Purchase order item not found.'),
                    ]);
                }

                if ($receiveQty === 0) {
                    continue;
                }

                $remaining = max(0, (int) $item->qty - (int) $item->received_qty);
                if ($receiveQty < 0 || $receiveQty > $remaining) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.receive_qty" => __('Receive quantity must be between 0 and :max.', ['max' => $remaining]),
                    ]);
                }

                $item->forceFill([
                    'received_qty' => (int) $item->received_qty + $receiveQty,
                ])->save();

                $this->stockService->adjust(
                    product: (int) $item->product_id,
                    variation: $item->variation_id !== null ? (int) $item->variation_id : null,
                    location: (int) $locked->location_id,
                    qtyChange: $receiveQty,
                    type: StockMovementType::Purchase,
                    reference: $locked,
                    note: __('PO :number received', ['number' => $locked->number]),
                    userId: $actor?->id,
                );

                $totalReceivedNow += $receiveQty;
            }

            if ($totalReceivedNow < 1) {
                throw ValidationException::withMessages([
                    'items' => __('Enter at least one quantity greater than zero to receive.'),
                ]);
            }

            $allReceived = $locked->items()->get()->every(
                fn (PurchaseOrderItem $item): bool => (int) $item->received_qty >= (int) $item->qty
            );

            $locked->forceFill([
                'status' => $allReceived ? PurchaseStatus::Received : PurchaseStatus::PartiallyReceived,
            ])->save();

            return $locked->fresh(['supplier', 'location', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    public function cancel(PurchaseOrder $po): PurchaseOrder
    {
        return DB::transaction(function () use ($po): PurchaseOrder {
            $locked = PurchaseOrder::query()->where('id', $po->id)->with('items')->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [PurchaseStatus::Draft, PurchaseStatus::Ordered], true)) {
                throw ValidationException::withMessages([
                    'status' => __('Only draft or unreceived purchase orders can be cancelled.'),
                ]);
            }

            $locked->forceFill(['status' => PurchaseStatus::Cancelled])->save();

            return $locked->fresh();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItemsAndTotals(PurchaseOrder $po, array $items, ?int $scopedVendorId, float $shippingAmount): void
    {
        $subtotal = 0.0;
        $taxTotal = 0.0;

        foreach ($items as $idx => $row) {
            $product = Product::query()->findOrFail((int) $row['product_id']);
            $this->assertSameVendorScope($product->vendor_id, $scopedVendorId, "items.{$idx}.product_id", __('Product does not belong to the purchase order owner.'));

            $variation = null;
            if (! empty($row['variation_id'])) {
                $variation = ProductVariation::query()
                    ->where('product_id', $product->id)
                    ->findOrFail((int) $row['variation_id']);
            }

            $qty = max(1, (int) $row['qty']);
            $unitCost = round((float) ($row['unit_cost'] ?? $variation?->cost_price ?? $product->cost_price ?? 0), 2);
            $tax = round((float) ($row['tax'] ?? 0), 2);
            $lineSub = round($qty * $unitCost, 2);
            $lineTotal = round($lineSub + $tax, 2);

            PurchaseOrderItem::query()->create([
                'purchase_order_id' => $po->id,
                'product_id' => $product->id,
                'variation_id' => $variation?->id,
                'sku' => $row['sku'] ?? $variation?->sku ?? $product->sku,
                'qty' => $qty,
                'received_qty' => 0,
                'unit_cost' => $unitCost,
                'tax' => $tax,
                'total' => $lineTotal,
            ]);

            $subtotal += $lineSub;
            $taxTotal += $tax;
        }

        $po->forceFill([
            'subtotal' => round($subtotal, 2),
            'tax_total' => round($taxTotal, 2),
            'shipping_amount' => round($shippingAmount, 2),
            'grand_total' => round($subtotal + $taxTotal + $shippingAmount, 2),
        ])->save();
    }

    protected function assertSameVendorScope(?int $entityVendorId, ?int $expectedVendorId, string $field, string $message): void
    {
        if ((int) ($entityVendorId ?? 0) !== (int) ($expectedVendorId ?? 0)) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    protected function generateUniqueNumber(): string
    {
        do {
            $number = 'PO-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (PurchaseOrder::query()->where('number', $number)->exists());

        return $number;
    }
}
