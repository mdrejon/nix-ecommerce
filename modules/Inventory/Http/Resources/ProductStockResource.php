<?php

namespace Modules\Inventory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Inventory\Models\ProductStock;

/** @mixin ProductStock */
class ProductStockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'variation_id' => $this->variation_id,
            'location_id' => $this->location_id,
            'qty' => (int) $this->qty,
            'reserved_qty' => (int) $this->reserved_qty,
            'available_qty' => $this->available_qty,
            'product' => $this->whenLoaded('product', fn (): ?array => $this->product ? [
                'id' => $this->product->id,
                'code' => $this->product->code,
                'name' => $this->product->name,
                'sku' => $this->product->sku,
                'vendor_id' => $this->product->vendor_id,
                'stock_qty' => (int) $this->product->stock_qty,
                'stock_status' => $this->product->stock_status?->value,
                'thumbnail_url' => $this->product->thumbnail?->url,
            ] : null),
            'variation' => $this->whenLoaded('variation', fn (): ?array => $this->variation ? [
                'id' => $this->variation->id,
                'sku' => $this->variation->sku,
                'stock_qty' => (int) $this->variation->stock_qty,
            ] : null),
            'location' => $this->whenLoaded('location', fn (): ?array => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->name,
                'vendor_id' => $this->location->vendor_id,
                'is_default' => (bool) $this->location->is_default,
            ] : null),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
