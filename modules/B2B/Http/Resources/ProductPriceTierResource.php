<?php

namespace Modules\B2B\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\B2B\Models\ProductPriceTier;

/** @mixin ProductPriceTier */
class ProductPriceTierResource extends JsonResource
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
            'min_qty' => (int) $this->min_qty,
            'price' => (float) $this->price,
            'customer_group' => $this->customer_group,
        ];
    }
}
