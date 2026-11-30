<?php

namespace Modules\Inventory\Services;

use App\Enums\StockMovementType;
use App\Enums\TransferStatusInv;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\StockTransfer;
use Modules\Inventory\Models\StockTransferItem;

class StockTransferService
{
    public function __construct(protected StockService $stockService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $vendorId = null, ?User $actor = null): StockTransfer
    {
        return DB::transaction(function () use ($data, $vendorId, $actor): StockTransfer {
            $scopedVendorId = $vendorId ?? (isset($data['vendor_id']) && $data['vendor_id'] !== '' ? (int) $data['vendor_id'] : null);

            $fromLocation = InventoryLocation::query()->findOrFail((int) $data['from_location_id']);
            $toLocation = InventoryLocation::query()->findOrFail((int) $data['to_location_id']);

            if ($fromLocation->id === $toLocation->id) {
                throw ValidationException::withMessages([
                    'to_location_id' => __('Destination location must differ from source location.'),
                ]);
            }

            $this->assertSameVendorScope($fromLocation->vendor_id, $scopedVendorId, 'from_location_id', __('Source location does not belong to the selected owner.'));
            $this->assertSameVendorScope($toLocation->vendor_id, $scopedVendorId, 'to_location_id', __('Destination location does not belong to the selected owner.'));

            $transfer = StockTransfer::query()->create([
                'vendor_id' => $scopedVendorId,
                'number' => $this->generateUniqueNumber(),
                'from_location_id' => $fromLocation->id,
                'to_location_id' => $toLocation->id,
                'status' => TransferStatusInv::Draft,
                'shipping_carrier' => $data['shipping_carrier'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'arrival_date' => $data['arrival_date'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => $actor?->id ?? (int) Auth::id(),
            ]);

            $this->syncItems($transfer, (array) ($data['items'] ?? []), $scopedVendorId);

            return $transfer->fresh(['fromLocation', 'toLocation', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(StockTransfer $transfer, array $data): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $data): StockTransfer {
            $locked = StockTransfer::query()->where('id', $transfer->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== TransferStatusInv::Draft) {
                throw ValidationException::withMessages([
                    'status' => __('Only draft transfers can be edited.'),
                ]);
            }

            $scopedVendorId = $locked->vendor_id !== null ? (int) $locked->vendor_id : null;
            $fromLocation = InventoryLocation::query()->findOrFail((int) ($data['from_location_id'] ?? $locked->from_location_id));
            $toLocation = InventoryLocation::query()->findOrFail((int) ($data['to_location_id'] ?? $locked->to_location_id));

            if ($fromLocation->id === $toLocation->id) {
                throw ValidationException::withMessages([
                    'to_location_id' => __('Destination location must differ from source location.'),
                ]);
            }

            $this->assertSameVendorScope($fromLocation->vendor_id, $scopedVendorId, 'from_location_id', __('Source location does not belong to the transfer owner.'));
            $this->assertSameVendorScope($toLocation->vendor_id, $scopedVendorId, 'to_location_id', __('Destination location does not belong to the transfer owner.'));

            $locked->forceFill([
                'from_location_id' => $fromLocation->id,
                'to_location_id' => $toLocation->id,
                'shipping_carrier' => $data['shipping_carrier'] ?? $locked->shipping_carrier,
                'tracking_number' => $data['tracking_number'] ?? $locked->tracking_number,
                'arrival_date' => $data['arrival_date'] ?? $locked->arrival_date,
                'note' => array_key_exists('note', $data) ? $data['note'] : $locked->note,
            ])->save();

            if (array_key_exists('items', $data)) {
                $locked->items()->delete();
                $this->syncItems($locked, (array) $data['items'], $scopedVendorId);
            }

            return $locked->fresh(['fromLocation', 'toLocation', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    /**
     * Ship a draft transfer: deducts stock from the source location and marks it in_transit.
     */
    public function ship(StockTransfer $transfer, ?User $actor = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $actor): StockTransfer {
            $locked = StockTransfer::query()
                ->where('id', $transfer->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransferStatusInv::Draft) {
                throw ValidationException::withMessages([
                    'status' => __('Only draft transfers can be shipped.'),
                ]);
            }

            if ($locked->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => __('Add at least one item before shipping the transfer.'),
                ]);
            }

            foreach ($locked->items as $item) {
                $this->stockService->adjust(
                    product: (int) $item->product_id,
                    variation: $item->variation_id !== null ? (int) $item->variation_id : null,
                    location: (int) $locked->from_location_id,
                    qtyChange: -(int) $item->qty,
                    type: StockMovementType::TransferOut,
                    reference: $locked,
                    note: __('Transfer :number shipped', ['number' => $locked->number]),
                    userId: $actor?->id,
                );
            }

            $locked->forceFill([
                'status' => TransferStatusInv::InTransit,
                'shipped_at' => now(),
            ])->save();

            return $locked->fresh(['fromLocation', 'toLocation', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    /**
     * Receive items at the destination location (all remaining quantities when $receiveItems is omitted).
     *
     * @param  array<int, array{stock_transfer_item_id: int, receive_qty: int}>|null  $receiveItems
     */
    public function receive(StockTransfer $transfer, ?array $receiveItems = null, ?User $actor = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $receiveItems, $actor): StockTransfer {
            $locked = StockTransfer::query()
                ->where('id', $transfer->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== TransferStatusInv::InTransit) {
                throw ValidationException::withMessages([
                    'status' => __('Only in-transit transfers can be received.'),
                ]);
            }

            if ($receiveItems === null || $receiveItems === []) {
                $receiveItems = $locked->items->map(fn (StockTransferItem $item): array => [
                    'stock_transfer_item_id' => $item->id,
                    'receive_qty' => max(0, (int) $item->qty - (int) $item->received_qty),
                ])->all();
            }

            $itemsById = $locked->items->keyBy('id');
            $totalReceivedNow = 0;

            foreach ($receiveItems as $idx => $entry) {
                $itemId = (int) ($entry['stock_transfer_item_id'] ?? 0);
                $receiveQty = (int) ($entry['receive_qty'] ?? 0);

                /** @var StockTransferItem|null $item */
                $item = $itemsById->get($itemId);
                if ($item === null) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.stock_transfer_item_id" => __('Transfer item not found.'),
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
                    location: (int) $locked->to_location_id,
                    qtyChange: $receiveQty,
                    type: StockMovementType::TransferIn,
                    reference: $locked,
                    note: __('Transfer :number received', ['number' => $locked->number]),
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
                fn (StockTransferItem $item): bool => (int) $item->received_qty >= (int) $item->qty
            );

            if ($allReceived) {
                $locked->forceFill([
                    'status' => TransferStatusInv::Received,
                    'received_at' => now(),
                ])->save();
            }

            return $locked->fresh(['fromLocation', 'toLocation', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    public function cancel(StockTransfer $transfer, ?User $actor = null): StockTransfer
    {
        return DB::transaction(function () use ($transfer, $actor): StockTransfer {
            $locked = StockTransfer::query()
                ->where('id', $transfer->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [TransferStatusInv::Draft, TransferStatusInv::InTransit], true)) {
                throw ValidationException::withMessages([
                    'status' => __('Received or cancelled transfers cannot be cancelled.'),
                ]);
            }

            if ($locked->status === TransferStatusInv::InTransit) {
                $anyReceived = $locked->items->contains(fn (StockTransferItem $item): bool => (int) $item->received_qty > 0);
                if ($anyReceived) {
                    throw ValidationException::withMessages([
                        'status' => __('Partially received transfers cannot be cancelled.'),
                    ]);
                }

                foreach ($locked->items as $item) {
                    $this->stockService->adjust(
                        product: (int) $item->product_id,
                        variation: $item->variation_id !== null ? (int) $item->variation_id : null,
                        location: (int) $locked->from_location_id,
                        qtyChange: (int) $item->qty,
                        type: StockMovementType::TransferIn,
                        reference: $locked,
                        note: __('Transfer :number cancelled restock', ['number' => $locked->number]),
                        userId: $actor?->id,
                    );
                }
            }

            $locked->forceFill(['status' => TransferStatusInv::Cancelled])->save();

            return $locked->fresh(['fromLocation', 'toLocation', 'items.product', 'items.variation', 'createdBy']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItems(StockTransfer $transfer, array $items, ?int $scopedVendorId): void
    {
        foreach ($items as $idx => $row) {
            $product = Product::query()->findOrFail((int) $row['product_id']);
            $this->assertSameVendorScope($product->vendor_id, $scopedVendorId, "items.{$idx}.product_id", __('Product does not belong to the transfer owner.'));

            $variation = null;
            if (! empty($row['variation_id'])) {
                $variation = ProductVariation::query()
                    ->where('product_id', $product->id)
                    ->findOrFail((int) $row['variation_id']);
            }

            StockTransferItem::query()->create([
                'stock_transfer_id' => $transfer->id,
                'product_id' => $product->id,
                'variation_id' => $variation?->id,
                'qty' => max(1, (int) $row['qty']),
                'received_qty' => 0,
            ]);
        }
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
            $number = 'TR-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (StockTransfer::query()->where('number', $number)->exists());

        return $number;
    }
}
