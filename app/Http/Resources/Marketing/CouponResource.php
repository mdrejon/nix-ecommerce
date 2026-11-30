<?php

namespace App\Http\Resources\Marketing;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'vendor_name' => $this->vendor?->name,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'discount_type' => $this->discount_type?->value ?? (string) $this->discount_type,
            'discount_type_label' => $this->discount_type?->label(),
            'discount_amount' => (float) $this->discount_amount,
            'max_discount_amount' => $this->max_discount_amount !== null ? (float) $this->max_discount_amount : null,
            'min_spend' => $this->min_spend !== null ? (float) $this->min_spend : null,
            'allow_free_shipping' => (bool) $this->allow_free_shipping,
            'usage_limit' => $this->usage_limit,
            'usage_limit_per_user' => $this->usage_limit_per_user,
            'used_count' => (int) $this->used_count,
            'applies_to' => $this->applies_to?->value ?? (string) $this->applies_to,
            'applies_to_label' => $this->applies_to?->label(),
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'is_active' => (bool) $this->is_active,
            'is_public' => (bool) $this->is_public,
            'product_ids' => $this->whenLoaded('items', fn () => $this->items->where('is_excluded', false)->where('item_type', 'product')->pluck('item_id')->values()->all()),
            'excluded_product_ids' => $this->whenLoaded('items', fn () => $this->items->where('is_excluded', true)->where('item_type', 'product')->pluck('item_id')->values()->all()),
            'category_ids' => $this->whenLoaded('items', fn () => $this->items->where('is_excluded', false)->where('item_type', 'category')->pluck('item_id')->values()->all()),
            'excluded_category_ids' => $this->whenLoaded('items', fn () => $this->items->where('is_excluded', true)->where('item_type', 'category')->pluck('item_id')->values()->all()),
            'vendor_ids' => $this->whenLoaded('items', fn () => $this->items->where('is_excluded', false)->where('item_type', 'vendor')->pluck('item_id')->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
