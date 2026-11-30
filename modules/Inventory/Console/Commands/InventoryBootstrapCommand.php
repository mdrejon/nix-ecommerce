<?php

namespace Modules\Inventory\Console\Commands;

use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Models\ProductStock;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Services\StockService;

class InventoryBootstrapCommand extends Command
{
    protected $signature = 'inventory:bootstrap';

    protected $description = 'Create default inventory locations per vendor and migrate existing product stock into product_stocks';

    public function handle(StockService $stockService): int
    {
        $inHouseLocation = $stockService->ensureDefaultLocation(null);
        $vendorLocations = [];

        Vendor::query()->select(['id', 'name'])->chunkById(100, function ($vendors) use ($stockService, &$vendorLocations): void {
            foreach ($vendors as $vendor) {
                $vendorLocations[$vendor->id] = $stockService->ensureDefaultLocation($vendor->id);
            }
        });

        $migrated = 0;

        Product::query()
            ->with('variations')
            ->chunkById(100, function ($products) use ($stockService, $inHouseLocation, &$vendorLocations, &$migrated): void {
                foreach ($products as $product) {
                    $vendorId = $product->vendor_id !== null ? (int) $product->vendor_id : null;
                    $location = $vendorId !== null
                        ? ($vendorLocations[$vendorId] ??= $stockService->ensureDefaultLocation($vendorId))
                        : $inHouseLocation;

                    DB::transaction(function () use ($product, $location, $stockService, &$migrated): void {
                        if ($product->type === ProductType::Variable && $product->variations->isNotEmpty()) {
                            foreach ($product->variations as $variation) {
                                $hasAnyLocationStock = ProductStock::query()
                                    ->where('product_id', $product->id)
                                    ->where('variation_id', $variation->id)
                                    ->exists();

                                if ($hasAnyLocationStock) {
                                    continue;
                                }

                                $qty = (int) $variation->stock_qty;
                                ProductStock::query()->create([
                                    'product_id' => $product->id,
                                    'variation_id' => $variation->id,
                                    'location_id' => $location->id,
                                    'qty' => $qty,
                                    'reserved_qty' => 0,
                                ]);

                                if ($qty !== 0) {
                                    StockMovement::query()->create([
                                        'product_id' => $product->id,
                                        'variation_id' => $variation->id,
                                        'location_id' => $location->id,
                                        'type' => StockMovementType::Adjustment,
                                        'qty_change' => $qty,
                                        'qty_after' => $qty,
                                        'note' => __('Initial inventory bootstrap'),
                                        'created_at' => now(),
                                    ]);
                                }

                                $migrated++;
                            }

                            $stockService->syncProductTotals($product);

                            return;
                        }

                        $hasAnyLocationStock = ProductStock::query()
                            ->where('product_id', $product->id)
                            ->whereNull('variation_id')
                            ->exists();

                        if ($hasAnyLocationStock) {
                            return;
                        }

                        $qty = (int) $product->stock_qty;
                        ProductStock::query()->create([
                            'product_id' => $product->id,
                            'variation_id' => null,
                            'location_id' => $location->id,
                            'qty' => $qty,
                            'reserved_qty' => 0,
                        ]);

                        if ($qty !== 0) {
                            StockMovement::query()->create([
                                'product_id' => $product->id,
                                'variation_id' => null,
                                'location_id' => $location->id,
                                'type' => StockMovementType::Adjustment,
                                'qty_change' => $qty,
                                'qty_after' => $qty,
                                'note' => __('Initial inventory bootstrap'),
                                'created_at' => now(),
                            ]);
                        }

                        $stockService->syncProductTotals($product);
                        $migrated++;
                    });
                }
            });

        $this->components->info("Inventory bootstrapped ({$migrated} stock row(s) initialized).");

        return self::SUCCESS;
    }
}
