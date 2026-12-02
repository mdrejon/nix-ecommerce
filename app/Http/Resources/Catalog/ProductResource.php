<?php

namespace App\Http\Resources\Catalog;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Uses the eager-loaded relation when present (list pages load `vendor:id,name`) to avoid N+1 queries.
        $vendor = $this->vendor_id
            ? ($this->relationLoaded('vendor') ? $this->vendor : DB::table('vendors')->select('id', 'name')->find($this->vendor_id))
            : null;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'slug' => $this->slug,
            'thumb_url' => $this->whenLoaded('thumbnail', fn (): ?string => $this->thumbnail?->thumb_url),
            'sku' => $this->sku,
            'type' => $this->type?->value,
            'vendor' => $vendor ? ['id' => (int) $vendor->id, 'name' => (string) $vendor->name] : null,
            'price_html_data' => [
                'regular' => (float) $this->regular_price,
                'sale' => $this->sale_price !== null ? (float) $this->sale_price : null,
                'min' => (float) $this->min_price,
                'max' => (float) $this->max_price,
            ],
            'effective_price' => $this->effective_price,
            'is_on_sale' => $this->is_on_sale,
            'discount_percent' => $this->discount_percent,
            'stock_qty' => (int) $this->stock_qty,
            'stock_status' => $this->stock_status?->value,
            'status' => [
                'value' => $this->status?->value,
                'label' => $this->status?->label(),
                'color' => $this->status?->color(),
            ],
            'is_featured' => (bool) $this->is_featured,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
