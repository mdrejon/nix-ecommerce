<?php

namespace Modules\Inventory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Inventory\Models\PurchaseOrderItem;

/** @mixin PurchaseOrderItem */
class PurchaseOrderItemResource extends JsonResource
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
            'sku' => $this->sku,
            'qty' => (int) $this->qty,
            'received_qty' => (int) $this->received_qty,
            'remaining_qty' => $this->remaining_qty,
            'unit_cost' => (float) $this->unit_cost,
            'tax' => (float) $this->tax,
            'total' => (float) $this->total,
        ];
    }
}
