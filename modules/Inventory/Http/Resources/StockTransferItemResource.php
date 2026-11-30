<?php

namespace Modules\Inventory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Inventory\Models\StockTransferItem;

/** @mixin StockTransferItem */
class StockTransferItemResource extends JsonResource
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
            'product_name' => $this->whenLoaded('product', fn (): ?string => $this->product?->name),
            'sku' => $this->whenLoaded('variation', fn (): ?string => $this->variation?->sku)
                ?? $this->whenLoaded('product', fn (): ?string => $this->product?->sku),
            'qty' => (int) $this->qty,
            'received_qty' => (int) $this->received_qty,
            'remaining_qty' => $this->remaining_qty,
        ];
    }
}
