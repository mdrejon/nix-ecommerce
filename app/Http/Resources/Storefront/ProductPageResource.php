<?php

namespace App\Http\Resources\Storefront;

use App\Enums\BackorderPolicy;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\CustomFieldValue;
use App\Models\ProductAttribute;
use App\Models\ProductGroupItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductPageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inStock = ! $this->manage_stock
            || $this->backorders !== BackorderPolicy::No
            || ($this->stock_status !== StockStatus::OutOfStock && (int) $this->stock_qty > 0);

        $gallery = collect();
        if ($this->thumbnail) {
            $gallery->push([
                'id' => $this->thumbnail->id,
                'url' => $this->thumbnail->url,
                'alt' => $this->thumbnail->alt ?: $this->name,
            ]);
        }

        if ($this->relationLoaded('media')) {
            foreach ($this->media as $media) {
                if ((int) $media->id !== (int) $this->thumbnail_id) {
                    $gallery->push([
                        'id' => $media->id,
                        'url' => $media->url,
                        'alt' => $media->alt ?: $this->name,
                    ]);
                }
            }
        }

        $variationMatrix = $this->type === ProductType::Variable
            ? $this->variationMatrix()
            : ['attributes' => [], 'variations' => []];

        $groupedSelected = $this->relationLoaded('attributeValues')
            ? $this->attributeValues->groupBy('pivot.attribute_id')
            : collect();

        $attributes = $this->relationLoaded('productAttributes')
            ? $this->productAttributes->map(function (ProductAttribute $pa) use ($groupedSelected): array {
                if ($pa->attribute !== null) {
                    $vals = ($groupedSelected->get($pa->attribute->id) ?? collect())
                        ->pluck('value')
                        ->values()
                        ->all();

                    return [
                        'name' => $pa->attribute->name,
                        'values' => $vals,
                        'is_visible' => (bool) $pa->is_visible,
                    ];
                }

                return [
                    'name' => $pa->custom_name,
                    'values' => is_array($pa->custom_values) ? $pa->custom_values : [],
                    'is_visible' => (bool) $pa->is_visible,
                ];
            })->filter(fn (array $row): bool => $row['is_visible'])->values()->all()
            : [];

        $customFields = $this->relationLoaded('customFieldValues')
            ? $this->customFieldValues
                ->filter(function (CustomFieldValue $cfv): bool {
                    $field = $cfv->customField;
                    if ($field === null || ! $field->is_active) {
                        return false;
                    }

                    $showIn = $field->show_in ?? [];

                    return $showIn === [] || in_array('storefront', $showIn, true) || in_array('product_page', $showIn, true);
                })
                ->sortBy(fn (CustomFieldValue $cfv): int => (int) ($cfv->customField?->sort_order ?? 0))
                ->map(fn (CustomFieldValue $cfv): array => [
                    'key' => $cfv->customField?->key,
                    'name' => $cfv->customField?->name,
                    'type' => $cfv->customField?->type?->value,
                    'value' => $cfv->value,
                ])
                ->values()
                ->all()
            : [];

        $groupedItems = $this->type === ProductType::Grouped && $this->relationLoaded('groupItems')
            ? $this->groupItems
                ->filter(fn (ProductGroupItem $item): bool => $item->childProduct !== null)
                ->map(fn (ProductGroupItem $item): array => [
                    'id' => $item->id,
                    'default_qty' => (int) $item->default_qty,
                    'product' => (new ProductCardResource($item->childProduct))->resolve($request),
                ])
                ->values()
                ->all()
            : [];

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'slug' => $this->slug,
            'url' => route('products.show', $this->slug),
            'type' => $this->type?->value ?? (string) $this->type,
            'sku' => $this->sku,
            'is_virtual' => (bool) $this->is_virtual,
            'is_downloadable' => (bool) $this->is_downloadable,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'video_url' => $this->video_url,
            'thumb_url' => $this->thumbnail?->url,
            'gallery' => $gallery->values()->all(),
            'regular_price' => (float) $this->regular_price,
            'sale_price' => $this->sale_price !== null ? (float) $this->sale_price : null,
            'effective_price' => (float) $this->effective_price,
            'min_price' => (float) ($this->min_price ?? $this->effective_price),
            'max_price' => (float) ($this->max_price ?? $this->effective_price),
            'discount_percent' => (int) $this->discount_percent,
            'is_on_sale' => (bool) $this->is_on_sale,
            'external_url' => $this->external_url,
            'external_button_text' => $this->external_button_text,
            'stock' => [
                'in_stock' => $inStock,
                'status' => $this->stock_status?->value ?? 'in_stock',
                'qty' => $this->hide_stock ? null : (int) $this->stock_qty,
                'hide_stock' => (bool) $this->hide_stock,
                'min_order_qty' => (int) $this->min_order_qty,
                'max_order_qty' => $this->max_order_qty ? (int) $this->max_order_qty : null,
                'sold_individually' => (bool) $this->sold_individually,
            ],
            'specs' => [
                'weight' => $this->weight,
                'length' => $this->length,
                'width' => $this->width,
                'height' => $this->height,
                'unit' => $this->unit?->short_name ?? $this->unit?->name,
            ],
            'warranty' => [
                'type' => $this->warranty_type?->value,
                'type_label' => $this->warranty_type?->label(),
                'period' => $this->warranty_period,
                'policy' => $this->warranty_policy,
            ],
            'estimated_delivery' => $this->estimated_delivery,
            'is_refundable' => (bool) $this->is_refundable,
            'refund_days' => (int) $this->refund_days,
            'allow_cod' => (bool) $this->allow_cod,
            'brand' => $this->brand ? [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
                'logo_url' => $this->brand->logo?->url,
            ] : null,
            'vendor' => $this->vendor ? [
                'id' => $this->vendor->id,
                'name' => $this->vendor->name,
                'slug' => $this->vendor->slug,
                'url' => route('shop.show', $this->vendor->slug),
                'profile_url' => route('shop.profile', $this->vendor->slug),
                'logo_url' => $this->vendor->logo?->url,
                'rating_avg' => (float) $this->vendor->rating_avg,
                'rating_count' => (int) $this->vendor->rating_count,
                'is_verified' => (bool) $this->vendor->is_verified,
            ] : null,
            'categories' => $this->categories->map(fn ($cat): array => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
            ])->values()->all(),
            'tags' => $this->tags->map(fn ($tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->values()->all(),
            'variation_matrix' => $variationMatrix,
            'attributes' => $attributes,
            'grouped_items' => $groupedItems,
            'custom_fields' => $customFields,
            // Wholesale tiers from the optional B2B module; the controller loads only the tiers visible to the viewer.
            'price_tiers' => $this->whenLoaded('priceTiers', fn (): array => $this->priceTiers
                ->sortBy('min_qty')
                ->map(fn ($tier): array => [
                    'variation_id' => $tier->variation_id,
                    'min_qty' => (int) $tier->min_qty,
                    'price' => (float) $tier->price,
                    'customer_group' => $tier->customer_group,
                ])->values()->all(), []),
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => (int) $this->rating_count,
            'total_sales' => (int) $this->total_sales,
            'views' => (int) $this->views,
        ];
    }
}
