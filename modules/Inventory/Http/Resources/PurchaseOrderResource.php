<?php

namespace Modules\Inventory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Inventory\Models\PurchaseOrder;

/** @mixin PurchaseOrder */
class PurchaseOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'vendor_name' => $this->whenLoaded('vendor', fn (): ?string => $this->vendor?->name),
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->whenLoaded('supplier', fn (): ?array => $this->supplier ? [
                'id' => $this->supplier->id,
                'name' => $this->supplier->name,
                'company_name' => $this->supplier->company_name,
            ] : null),
            'location_id' => $this->location_id,
            'location' => $this->whenLoaded('location', fn (): ?array => $this->location ? [
                'id' => $this->location->id,
                'name' => $this->location->name,
            ] : null),
            'number' => $this->number,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'currency' => $this->currency,
            'payment_terms' => [
                'value' => $this->payment_terms->value,
                'label' => $this->payment_terms->label(),
            ],
            'purchase_date' => $this->purchase_date?->toDateString(),
            'arrival_date' => $this->arrival_date?->toDateString(),
            'shipping_carrier' => $this->shipping_carrier,
            'tracking_number' => $this->tracking_number,
            'subtotal' => (float) $this->subtotal,
            'tax_total' => (float) $this->tax_total,
            'shipping_amount' => (float) $this->shipping_amount,
            'grand_total' => (float) $this->grand_total,
            'note' => $this->note,
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('createdBy', fn (): ?string => $this->createdBy?->name),
            'items' => PurchaseOrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
