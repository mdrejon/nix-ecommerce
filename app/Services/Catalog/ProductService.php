<?php

namespace App\Services\Catalog;

use App\Enums\ProductRelationType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Events\Catalog\ProductSaved;
use App\Http\Resources\Catalog\ProductDetailResource;
use App\Models\CustomFieldValue;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductDownload;
use App\Models\ProductGroupItem;
use App\Models\ProductRelation;
use App\Models\ProductVariation;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\MissingValue;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\MediaManager\Models\Media;

class ProductService
{
    public function __construct(protected VariationSyncService $variationSync) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $vendorId = null): Product
    {
        return DB::transaction(function () use ($data, $vendorId): Product {
            $attributes = $this->extractProductAttributes($data);
            $attributes['vendor_id'] = $vendorId ?? ($data['vendor_id'] ?? null);
            $attributes['code'] = $this->generateUniqueCode();

            if (($attributes['status'] ?? null) === ProductStatus::Published->value && empty($attributes['published_at'])) {
                $attributes['published_at'] = now();
            }

            $product = Product::query()->create($attributes);

            $this->syncRelations($product, $data);
            $this->recalculatePriceRange($product);

            $fresh = $product->fresh();
            ProductSaved::dispatch($fresh, $data);

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $attributes = $this->extractProductAttributes($data);

            if (($attributes['status'] ?? null) === ProductStatus::Published->value && $product->published_at === null) {
                $attributes['published_at'] = now();
            }

            $product->update($attributes);

            $this->syncRelations($product, $data);
            $this->recalculatePriceRange($product);

            $fresh = $product->fresh();
            ProductSaved::dispatch($fresh, $data);

            return $fresh;
        });
    }

    public function generateUniqueCode(): string
    {
        do {
            $code = Str::upper(Str::random(15));
        } while (Product::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    public function recalculatePriceRange(Product $product): void
    {
        if ($product->type === ProductType::Variable) {
            $activeVariations = $product->variations()->where('is_active', true)->get();

            if ($activeVariations->isNotEmpty()) {
                $prices = $activeVariations->map(fn (ProductVariation $v): float => $v->effective_price);
                $totalStock = (int) $activeVariations->sum('stock_qty');
                $anyInStock = $activeVariations->contains(
                    fn (ProductVariation $v): bool => $v->stock_status !== StockStatus::OutOfStock
                );

                $product->forceFill([
                    'min_price' => (float) $prices->min(),
                    'max_price' => (float) $prices->max(),
                    'stock_qty' => $totalStock,
                    'stock_status' => $anyInStock ? StockStatus::InStock : StockStatus::OutOfStock,
                ])->saveQuietly();

                return;
            }
        }

        $minPrice = $product->effective_price;
        $maxPrice = (float) $product->regular_price;

        $product->forceFill([
            'min_price' => $minPrice,
            'max_price' => max($minPrice, $maxPrice),
        ])->saveQuietly();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function extractProductAttributes(array $data): array
    {
        $attributes = Arr::except($data, [
            'category_ids',
            'primary_category_id',
            'gallery_ids',
            'tags',
            'attributes',
            'variations',
            'variation_attributes',
            'related_product_ids',
            'upsell_product_ids',
            'cross_sell_product_ids',
            'group_items',
            'downloads',
            'custom_fields',
        ]);

        if (($attributes['manage_stock'] ?? true) && isset($attributes['stock_qty']) && (int) $attributes['stock_qty'] <= 0) {
            if (($attributes['stock_status'] ?? StockStatus::InStock->value) === StockStatus::InStock->value) {
                $attributes['stock_status'] = ($attributes['backorders'] ?? 'no') === 'no'
                    ? StockStatus::OutOfStock->value
                    : StockStatus::Backorder->value;
            }
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function syncRelations(Product $product, array $data): void
    {
        if (array_key_exists('category_ids', $data)) {
            $this->syncCategories(
                $product,
                array_map('intval', $data['category_ids'] ?? []),
                isset($data['primary_category_id']) ? (int) $data['primary_category_id'] : null,
            );
        }

        if (array_key_exists('gallery_ids', $data)) {
            $product->syncMedia(array_map('intval', $data['gallery_ids'] ?? []), 'gallery');
        }

        if (array_key_exists('tags', $data)) {
            $this->syncTags($product, $data['tags'] ?? []);
        }

        if (array_key_exists('attributes', $data)) {
            $this->syncAttributes($product, $data['attributes'] ?? []);
        }

        if (array_key_exists('variations', $data) || array_key_exists('variation_attributes', $data)) {
            $this->variationSync->sync(
                $product,
                $data['variation_attributes'] ?? [],
                $data['variations'] ?? [],
            );
        }

        $this->syncProductRelations($product, $data);

        if (array_key_exists('group_items', $data)) {
            $this->syncGroupItems($product, $data['group_items'] ?? []);
        }

        if (array_key_exists('downloads', $data)) {
            $this->syncDownloads($product, $data['downloads'] ?? []);
        }

        if (array_key_exists('custom_fields', $data)) {
            $this->syncCustomFields($product, $data['custom_fields'] ?? []);
        }
    }

    /**
     * @param  list<int>  $categoryIds
     */
    protected function syncCategories(Product $product, array $categoryIds, ?int $primaryId): void
    {
        $uniqueIds = array_values(array_unique(array_filter($categoryIds)));
        if ($uniqueIds === []) {
            $product->categories()->sync([]);

            return;
        }

        if ($primaryId === null || ! in_array($primaryId, $uniqueIds, true)) {
            $primaryId = $uniqueIds[0];
        }

        $pivot = [];
        foreach ($uniqueIds as $id) {
            $pivot[$id] = ['is_primary' => $id === $primaryId];
        }

        $product->categories()->sync($pivot);
    }

    /**
     * @param  list<int|string>  $tags
     */
    protected function syncTags(Product $product, array $tags): void
    {
        $tagIds = [];

        foreach ($tags as $tag) {
            if (is_numeric($tag)) {
                $tagIds[] = (int) $tag;

                continue;
            }

            $name = trim((string) $tag);
            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name) ?: Str::lower($name);
            $record = Tag::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );

            $tagIds[] = $record->id;
        }

        $product->tags()->sync(array_values(array_unique($tagIds)));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function syncAttributes(Product $product, array $rows): void
    {
        $product->productAttributes()->delete();
        DB::table('product_attribute_values')->where('product_id', $product->id)->delete();

        $valuePivotRows = [];

        foreach ($rows as $index => $row) {
            $attributeId = isset($row['attribute_id']) && $row['attribute_id'] !== null
                ? (int) $row['attribute_id']
                : null;

            ProductAttribute::query()->create([
                'product_id' => $product->id,
                'attribute_id' => $attributeId,
                'custom_name' => $attributeId === null ? ($row['custom_name'] ?? null) : null,
                'custom_values' => $attributeId === null ? ($row['custom_values'] ?? []) : null,
                'used_for_variation' => (bool) ($row['used_for_variation'] ?? false),
                'is_visible' => (bool) ($row['is_visible'] ?? true),
                'sort_order' => (int) ($row['sort_order'] ?? $index),
            ]);

            if ($attributeId !== null && ! empty($row['value_ids']) && is_array($row['value_ids'])) {
                foreach (array_unique(array_map('intval', $row['value_ids'])) as $valueId) {
                    $valuePivotRows[] = [
                        'product_id' => $product->id,
                        'attribute_id' => $attributeId,
                        'attribute_value_id' => $valueId,
                    ];
                }
            }
        }

        if ($valuePivotRows !== []) {
            DB::table('product_attribute_values')->insert($valuePivotRows);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function syncProductRelations(Product $product, array $data): void
    {
        $map = [
            'related_product_ids' => ProductRelationType::Related->value,
            'upsell_product_ids' => ProductRelationType::Upsell->value,
            'cross_sell_product_ids' => ProductRelationType::CrossSell->value,
        ];

        foreach ($map as $key => $type) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            ProductRelation::query()
                ->where('product_id', $product->id)
                ->where('type', $type)
                ->delete();

            $ids = array_values(array_unique(array_filter(
                array_map('intval', $data[$key] ?? []),
                fn (int $id): bool => $id > 0 && $id !== (int) $product->id,
            )));

            foreach ($ids as $index => $relatedId) {
                ProductRelation::query()->create([
                    'product_id' => $product->id,
                    'related_product_id' => $relatedId,
                    'type' => $type,
                    'sort_order' => $index,
                ]);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    protected function syncGroupItems(Product $product, array $items): void
    {
        $product->groupItems()->delete();

        foreach ($items as $index => $item) {
            $childProductId = (int) ($item['child_product_id'] ?? 0);
            if ($childProductId <= 0 || $childProductId === (int) $product->id) {
                continue;
            }

            ProductGroupItem::query()->create([
                'parent_product_id' => $product->id,
                'child_product_id' => $childProductId,
                'child_variation_id' => isset($item['child_variation_id']) ? (int) $item['child_variation_id'] : null,
                'qty' => max(1, (int) ($item['qty'] ?? 1)),
                'sort_order' => (int) ($item['sort_order'] ?? $index),
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $downloads
     */
    protected function syncDownloads(Product $product, array $downloads): void
    {
        $product->downloads()->delete();

        foreach ($downloads as $row) {
            $mediaId = isset($row['media_id']) && $row['media_id'] !== null ? (int) $row['media_id'] : null;

            if ($mediaId !== null) {
                $media = Media::query()->findOrFail($mediaId);
                if ($media->disk !== 'local') {
                    throw ValidationException::withMessages([
                        'downloads' => 'Digital download files must be stored on the private local disk.',
                    ]);
                }
            }

            ProductDownload::query()->create([
                'product_id' => $product->id,
                'variation_id' => isset($row['variation_id']) ? (int) $row['variation_id'] : null,
                'name' => (string) $row['name'],
                'media_id' => $mediaId,
                'external_url' => $row['external_url'] ?? null,
                'download_limit' => isset($row['download_limit']) ? (int) $row['download_limit'] : null,
                'expiry_days' => isset($row['expiry_days']) ? (int) $row['expiry_days'] : null,
            ]);
        }
    }

    /**
     * @param  array<int|string, mixed>  $customFields
     */
    protected function syncCustomFields(Product $product, array $customFields): void
    {
        $product->customFieldValues()->delete();

        foreach ($customFields as $keyOrIndex => $entry) {
            if (is_array($entry) && isset($entry['custom_field_id'])) {
                $fieldId = (int) $entry['custom_field_id'];
                $value = $entry['value'] ?? null;
            } else {
                $fieldId = (int) $keyOrIndex;
                $value = $entry;
            }

            if ($fieldId <= 0) {
                continue;
            }

            CustomFieldValue::query()->create([
                'custom_field_id' => $fieldId,
                'entity_type' => $product->getMorphClass(),
                'entity_id' => $product->id,
                'value' => is_array($value) ? json_encode($value) : ($value !== null ? (string) $value : null),
            ]);
        }
    }

    /**
     * Build a pre-filled draft duplication payload preserving categories, attributes, variations, gallery, relations, and extras.
     *
     * @return array<string, mixed>
     */
    public function duplicatePayload(Product $product, Request $request): array
    {
        $product->load([
            'thumbnail',
            'metaImage',
            'media',
            'categories',
            'tags',
            'productAttributes.attribute',
            'attributeValues',
            'variations.attributeValues',
            'variations.image',
            'relations',
            'groupItems',
            'downloads',
            'customFieldValues',
        ]);

        $payload = array_filter(
            (new ProductDetailResource($product))->toArray($request),
            fn (mixed $value): bool => ! $value instanceof MissingValue,
        );
        $payload['id'] = null;
        $payload['code'] = null;
        $payload['slug'] = $product->generateUniqueSlug("{$product->slug}-copy");
        $payload['sku'] = $product->sku ? "{$product->sku}-COPY" : null;
        $payload['status'] = ProductStatus::Draft->value;

        if (! empty($payload['variations'])) {
            $payload['variations'] = array_map(function (array $variation): array {
                $variation['id'] = null;
                $variation['sku'] = ! empty($variation['sku']) ? "{$variation['sku']}-COPY" : null;

                return $variation;
            }, $payload['variations']);
        }

        $groupedValues = $product->attributeValues->groupBy('pivot.attribute_id');
        $payload['variation_attributes'] = $product->productAttributes
            ->where('used_for_variation', true)
            ->filter(fn ($pa): bool => $pa->attribute_id !== null)
            ->map(fn ($pa): array => [
                'attribute_id' => $pa->attribute_id,
                'value_ids' => $groupedValues->get($pa->attribute_id)?->pluck('id')->all() ?? [],
            ])
            ->values()
            ->all();

        return $payload;
    }
}
