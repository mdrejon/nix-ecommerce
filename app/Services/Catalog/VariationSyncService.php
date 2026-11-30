<?php

namespace App\Services\Catalog;

use App\Enums\StockStatus;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VariationSyncService
{
    /**
     * Build cartesian combinations (not persisted) from selected variation attributes & value IDs.
     *
     * @param  list<array{attribute_id: int, value_ids: list<int>}>  $variationAttributes
     * @return list<array{values: array<int, int>, labels: list<string>}>
     */
    public function cartesianCombinations(array $variationAttributes): array
    {
        $sets = [];
        $allValueIds = [];

        foreach ($variationAttributes as $item) {
            $attrId = (int) $item['attribute_id'];
            $valIds = array_values(array_unique(array_map('intval', $item['value_ids'] ?? [])));

            if ($valIds === []) {
                continue;
            }

            $sets[] = ['attribute_id' => $attrId, 'value_ids' => $valIds];
            array_push($allValueIds, ...$valIds);
        }

        if ($sets === []) {
            return [];
        }

        $valueNames = AttributeValue::query()
            ->whereIn('id', array_unique($allValueIds))
            ->pluck('value', 'id');

        $combinations = [['values' => [], 'labels' => []]];

        foreach ($sets as $set) {
            $next = [];
            foreach ($combinations as $existing) {
                foreach ($set['value_ids'] as $valueId) {
                    $values = $existing['values'];
                    $values[$set['attribute_id']] = $valueId;

                    $labels = $existing['labels'];
                    $labels[] = (string) ($valueNames[$valueId] ?? $valueId);

                    $next[] = ['values' => $values, 'labels' => $labels];
                }
            }
            $combinations = $next;
        }

        return $combinations;
    }

    /**
     * Sync variation attributes and variations for a variable product, checking unique combinations.
     *
     * @param  list<array{attribute_id: int, value_ids: list<int>}>  $variationAttributes
     * @param  list<array<string, mixed>>  $variations
     */
    public function sync(Product $product, array $variationAttributes, array $variations): void
    {
        // Reject duplicate attribute-value combinations
        $seenKeys = [];
        foreach ($variations as $index => $row) {
            $valuesMap = $this->normalizeValuesMap($row['values'] ?? []);
            if ($valuesMap === []) {
                throw ValidationException::withMessages([
                    "variations.{$index}.values" => 'Each variation must specify at least one attribute value.',
                ]);
            }

            $signature = $this->combinationSignature($valuesMap);
            if (isset($seenKeys[$signature])) {
                throw ValidationException::withMessages([
                    "variations.{$index}.values" => 'Duplicate variation combination detected.',
                ]);
            }

            $seenKeys[$signature] = true;
        }

        $this->syncVariationAttributes($product, $variationAttributes);

        $existingIds = $product->variations()->pluck('id')->all();
        $keptIds = array_values(array_filter(array_map(
            fn (array $row): ?int => isset($row['id']) ? (int) $row['id'] : null,
            $variations,
        )));

        $toDeleteIds = array_values(array_diff($existingIds, $keptIds));
        if ($toDeleteIds !== []) {
            ProductVariation::query()
                ->where('product_id', $product->id)
                ->whereIn('id', $toDeleteIds)
                ->delete();
        }

        foreach ($variations as $index => $row) {
            $variationId = isset($row['id']) ? (int) $row['id'] : null;
            $stockQty = (int) ($row['stock_qty'] ?? 0);
            $stockStatus = $row['stock_status'] ?? ($stockQty > 0 ? StockStatus::InStock->value : StockStatus::OutOfStock->value);

            $payload = [
                'product_id' => $product->id,
                'sku' => $row['sku'] ?? null,
                'barcode' => $row['barcode'] ?? null,
                'regular_price' => (float) ($row['regular_price'] ?? 0),
                'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== '' ? (float) $row['sale_price'] : null,
                'sale_starts_at' => $row['sale_starts_at'] ?? null,
                'sale_ends_at' => $row['sale_ends_at'] ?? null,
                'cost_price' => isset($row['cost_price']) && $row['cost_price'] !== '' ? (float) $row['cost_price'] : null,
                'stock_qty' => $stockQty,
                'stock_status' => $stockStatus,
                'weight' => $row['weight'] ?? null,
                'length' => $row['length'] ?? null,
                'width' => $row['width'] ?? null,
                'height' => $row['height'] ?? null,
                'image_id' => $row['image_id'] ?? null,
                'is_active' => (bool) ($row['is_active'] ?? true),
                'sort_order' => (int) ($row['sort_order'] ?? $index),
            ];

            if ($variationId !== null && in_array($variationId, $existingIds, true)) {
                /** @var ProductVariation $variation */
                $variation = ProductVariation::query()->where('product_id', $product->id)->findOrFail($variationId);
                $variation->update($payload);
            } else {
                $variation = ProductVariation::query()->create($payload);
            }

            $valuesMap = $this->normalizeValuesMap($row['values'] ?? []);
            DB::table('product_variation_values')->where('variation_id', $variation->id)->delete();

            $pivotRows = [];
            foreach ($valuesMap as $attrId => $valueId) {
                $pivotRows[] = [
                    'variation_id' => $variation->id,
                    'attribute_id' => $attrId,
                    'attribute_value_id' => $valueId,
                ];
            }

            if ($pivotRows !== []) {
                DB::table('product_variation_values')->insert($pivotRows);
            }
        }
    }

    /**
     * @param  list<array{attribute_id: int, value_ids: list<int>}>  $variationAttributes
     */
    protected function syncVariationAttributes(Product $product, array $variationAttributes): void
    {
        if ($variationAttributes === []) {
            return;
        }

        foreach ($variationAttributes as $index => $item) {
            $attributeId = (int) $item['attribute_id'];
            $valueIds = array_values(array_unique(array_map('intval', $item['value_ids'] ?? [])));

            ProductAttribute::query()->updateOrCreate(
                ['product_id' => $product->id, 'attribute_id' => $attributeId],
                [
                    'used_for_variation' => true,
                    'is_visible' => true,
                    'sort_order' => $index,
                ],
            );

            DB::table('product_attribute_values')
                ->where('product_id', $product->id)
                ->where('attribute_id', $attributeId)
                ->delete();

            $rows = array_map(fn (int $valueId): array => [
                'product_id' => $product->id,
                'attribute_id' => $attributeId,
                'attribute_value_id' => $valueId,
            ], $valueIds);

            if ($rows !== []) {
                DB::table('product_attribute_values')->insert($rows);
            }
        }
    }

    /**
     * @param  array<int|string, int|string>  $values
     * @return array<int, int>
     */
    protected function normalizeValuesMap(array $values): array
    {
        $normalized = [];
        foreach ($values as $attrId => $valueId) {
            $normalized[(int) $attrId] = (int) $valueId;
        }

        ksort($normalized);

        return $normalized;
    }

    /**
     * @param  array<int, int>  $valuesMap
     */
    protected function combinationSignature(array $valuesMap): string
    {
        $parts = [];
        foreach ($valuesMap as $attrId => $valueId) {
            $parts[] = "{$attrId}:{$valueId}";
        }

        return implode('|', $parts);
    }
}
