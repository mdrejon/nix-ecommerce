<?php

namespace App\Services\Catalog;

use App\Contracts\StockKeeper;
use App\Enums\BackorderPolicy;
use App\Enums\StockStatus;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Validation\ValidationException;

class DefaultStockKeeper implements StockKeeper
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function deduct(int $productId, ?int $variationId, int $qty, ?int $vendorId = null, array $context = []): void
    {
        $product = Product::query()->lockForUpdate()->findOrFail($productId);

        if ($variationId !== null) {
            $variation = ProductVariation::query()
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->findOrFail($variationId);

            if ($product->manage_stock && $product->backorders === BackorderPolicy::No && $variation->stock_qty < $qty) {
                throw ValidationException::withMessages([
                    'cart' => __('Insufficient stock for :name.', ['name' => $product->name]),
                ]);
            }

            if ($product->manage_stock) {
                $newQty = max(0, (int) $variation->stock_qty - $qty);
                $variation->update([
                    'stock_qty' => $newQty,
                    'stock_status' => $newQty > 0
                        ? StockStatus::InStock
                        : ($product->backorders !== BackorderPolicy::No ? StockStatus::OnBackorder : StockStatus::OutOfStock),
                ]);
            }

            $this->syncProductTotals($product);

            return;
        }

        if (! $product->manage_stock) {
            return;
        }

        if ($product->backorders === BackorderPolicy::No && $product->stock_qty < $qty) {
            throw ValidationException::withMessages([
                'cart' => __('Insufficient stock for :name.', ['name' => $product->name]),
            ]);
        }

        $newQty = max(0, (int) $product->stock_qty - $qty);
        $product->update([
            'stock_qty' => $newQty,
            'stock_status' => $newQty > 0
                ? StockStatus::InStock
                : ($product->backorders !== BackorderPolicy::No ? StockStatus::OnBackorder : StockStatus::OutOfStock),
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function restore(int $productId, ?int $variationId, int $qty, ?int $vendorId = null, array $context = []): void
    {
        $product = Product::query()->lockForUpdate()->find($productId);
        if ($product === null) {
            return;
        }

        if ($variationId !== null) {
            $variation = ProductVariation::query()
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->find($variationId);

            if ($variation !== null && $product->manage_stock) {
                $newQty = (int) $variation->stock_qty + $qty;
                $variation->update([
                    'stock_qty' => $newQty,
                    'stock_status' => $newQty > 0 ? StockStatus::InStock : $variation->stock_status,
                ]);
            }

            $this->syncProductTotals($product);

            return;
        }

        if (! $product->manage_stock) {
            return;
        }

        $newQty = (int) $product->stock_qty + $qty;
        $product->update([
            'stock_qty' => $newQty,
            'stock_status' => $newQty > 0 ? StockStatus::InStock : $product->stock_status,
        ]);
    }

    protected function syncProductTotals(Product $product): void
    {
        if (! $product->manage_stock) {
            return;
        }

        $totalQty = (int) $product->variations()->where('is_active', true)->sum('stock_qty');
        $product->update([
            'stock_qty' => $totalQty,
            'stock_status' => $totalQty > 0
                ? StockStatus::InStock
                : ($product->backorders !== BackorderPolicy::No ? StockStatus::OnBackorder : StockStatus::OutOfStock),
        ]);
    }
}
