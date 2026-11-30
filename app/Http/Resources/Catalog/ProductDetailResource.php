<?php

namespace App\Http\Resources\Catalog;

use App\Enums\ProductRelationType;
use App\Http\Resources\MediaResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $gallery = $this->relationLoaded('media')
            ? $this->media->where('pivot.collection', 'gallery')->values()
            : collect();

        $primaryCategory = $this->relationLoaded('categories')
            ? $this->categories->firstWhere('pivot.is_primary', true)
            : null;

        return [
            'id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'code' => $this->code,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type?->value,
            'is_virtual' => (bool) $this->is_virtual,
            'is_downloadable' => (bool) $this->is_downloadable,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'brand_id' => $this->brand_id,
            'unit_id' => $this->unit_id,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'thumbnail_id' => $this->thumbnail_id,
            'thumbnail' => $this->whenLoaded('thumbnail', fn () => $this->thumbnail ? new MediaResource($this->thumbnail) : null),
            'gallery' => MediaResource::collection($gallery),
            'gallery_ids' => $gallery->pluck('id')->values()->all(),
            'video_url' => $this->video_url,
            'regular_price' => (float) $this->regular_price,
            'sale_price' => $this->sale_price !== null ? (float) $this->sale_price : null,
            'sale_starts_at' => $this->sale_starts_at?->toIso8601String(),
            'sale_ends_at' => $this->sale_ends_at?->toIso8601String(),
            'cost_price' => $this->cost_price !== null ? (float) $this->cost_price : null,
            'min_price' => (float) $this->min_price,
            'max_price' => (float) $this->max_price,
            'external_url' => $this->external_url,
            'external_button_text' => $this->external_button_text,
            'tax_class_id' => $this->tax_class_id,
            'shipping_class_id' => $this->shipping_class_id,
            'weight' => $this->weight,
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'manage_stock' => (bool) $this->manage_stock,
            'stock_qty' => (int) $this->stock_qty,
            'stock_status' => $this->stock_status?->value,
            'backorders' => $this->backorders?->value,
            'low_stock_threshold' => $this->low_stock_threshold,
            'hide_stock' => (bool) $this->hide_stock,
            'sold_individually' => (bool) $this->sold_individually,
            'min_order_qty' => (int) $this->min_order_qty,
            'max_order_qty' => $this->max_order_qty,
            'allow_cod' => (bool) $this->allow_cod,
            'estimated_delivery' => $this->estimated_delivery,
            'warranty_type' => $this->warranty_type?->value,
            'warranty_period' => $this->warranty_period,
            'warranty_policy' => $this->warranty_policy,
            'purchase_note' => $this->purchase_note,
            'available_from' => $this->available_from?->toIso8601String(),
            'available_to' => $this->available_to?->toIso8601String(),
            'channels' => $this->channels,
            'download_limit' => $this->download_limit,
            'download_expiry_days' => $this->download_expiry_days,
            'is_featured' => (bool) $this->is_featured,
            'is_refundable' => (bool) $this->is_refundable,
            'refund_days' => $this->refund_days,
            'reviews_enabled' => (bool) $this->reviews_enabled,
            'status' => $this->status?->value,
            'rejection_reason' => $this->rejection_reason,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'meta_keywords' => $this->meta_keywords,
            'meta_image_id' => $this->meta_image_id,
            'meta_image' => $this->whenLoaded('metaImage', fn () => $this->metaImage ? new MediaResource($this->metaImage) : null),
            'category_ids' => $this->whenLoaded('categories', fn (): array => $this->categories->pluck('id')->all()),
            'primary_category_id' => $primaryCategory?->id,
            'tags' => $this->whenLoaded('tags', fn (): array => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->all()),
            'attributes' => $this->whenLoaded('productAttributes', function (): array {
                $groupedValues = $this->relationLoaded('attributeValues')
                    ? $this->attributeValues->groupBy('pivot.attribute_id')
                    : collect();

                return $this->productAttributes->map(fn ($pa): array => [
                    'id' => $pa->id,
                    'attribute_id' => $pa->attribute_id,
                    'custom_name' => $pa->custom_name,
                    'custom_values' => $pa->custom_values,
                    'used_for_variation' => (bool) $pa->used_for_variation,
                    'is_visible' => (bool) $pa->is_visible,
                    'value_ids' => $pa->attribute_id !== null
                        ? ($groupedValues->get($pa->attribute_id)?->pluck('id')->all() ?? [])
                        : [],
                ])->values()->all();
            }),
            'variations' => $this->whenLoaded('variations', fn (): array => $this->variations->map(fn ($v): array => [
                'id' => $v->id,
                'sku' => $v->sku,
                'barcode' => $v->barcode,
                'regular_price' => (float) $v->regular_price,
                'sale_price' => $v->sale_price !== null ? (float) $v->sale_price : null,
                'cost_price' => $v->cost_price !== null ? (float) $v->cost_price : null,
                'stock_qty' => (int) $v->stock_qty,
                'stock_status' => $v->stock_status?->value,
                'weight' => $v->weight,
                'image_id' => $v->image_id,
                'image_url' => $v->relationLoaded('image') ? $v->image?->url : null,
                'is_active' => (bool) $v->is_active,
                'values' => $v->relationLoaded('attributeValues')
                    ? $v->attributeValues->mapWithKeys(fn ($val): array => [(int) $val->pivot->attribute_id => $val->id])->all()
                    : [],
            ])->values()->all()),
            'variation_matrix' => $this->when(
                $this->relationLoaded('variations') && $this->variations->isNotEmpty(),
                fn (): array => $this->variationMatrix(),
            ),
            'related_product_ids' => $this->whenLoaded('relations', fn (): array => $this->relations
                ->where('type', ProductRelationType::Related)
                ->pluck('related_product_id')
                ->values()
                ->all()),
            'upsell_product_ids' => $this->whenLoaded('relations', fn (): array => $this->relations
                ->where('type', ProductRelationType::Upsell)
                ->pluck('related_product_id')
                ->values()
                ->all()),
            'cross_sell_product_ids' => $this->whenLoaded('relations', fn (): array => $this->relations
                ->where('type', ProductRelationType::CrossSell)
                ->pluck('related_product_id')
                ->values()
                ->all()),
            'group_items' => $this->whenLoaded('groupItems', fn (): array => $this->groupItems->map(fn ($item): array => [
                'child_product_id' => $item->child_product_id,
                'child_variation_id' => $item->child_variation_id,
                'qty' => (int) $item->qty,
            ])->values()->all()),
            'downloads' => $this->whenLoaded('downloads', fn (): array => $this->downloads->map(fn ($dl): array => [
                'id' => $dl->id,
                'variation_id' => $dl->variation_id,
                'name' => $dl->name,
                'media_id' => $dl->media_id,
                'external_url' => $dl->external_url,
                'download_limit' => $dl->download_limit,
                'expiry_days' => $dl->expiry_days,
            ])->values()->all()),
            'custom_fields' => $this->whenLoaded('customFieldValues', fn (): array => $this->customFieldValues
                ->mapWithKeys(fn ($cfv): array => [(int) $cfv->custom_field_id => $cfv->value])
                ->all()),
            // Provided by the optional B2B module (dynamic `priceTiers` relation), loaded only when the module is enabled.
            'price_tiers' => $this->whenLoaded('priceTiers', fn (): array => $this->priceTiers
                ->sortBy([['variation_id', 'asc'], ['min_qty', 'asc']])
                ->map(fn ($tier): array => [
                    'id' => $tier->id,
                    'variation_id' => $tier->variation_id,
                    'min_qty' => (int) $tier->min_qty,
                    'price' => (float) $tier->price,
                    'customer_group' => $tier->customer_group,
                ])->values()->all()),
        ];
    }
}
