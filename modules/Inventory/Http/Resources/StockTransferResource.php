<?php

namespace Modules\Inventory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Inventory\Models\StockTransfer;

/** @mixin StockTransfer */
class StockTransferResource extends JsonResource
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
            'number' => $this->number,
            'from_location_id' => $this->from_location_id,
            'from_location' => $this->whenLoaded('fromLocation', fn (): ?array => $this->fromLocation ? [
                'id' => $this->fromLocation->id,
                'name' => $this->fromLocation->name,
            ] : null),
            'to_location_id' => $this->to_location_id,
            'to_location' => $this->whenLoaded('toLocation', fn (): ?array => $this->toLocation ? [
                'id' => $this->toLocation->id,
                'name' => $this->toLocation->name,
            ] : null),
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'shipping_carrier' => $this->shipping_carrier,
            'tracking_number' => $this->tracking_number,
            'arrival_date' => $this->arrival_date?->toDateString(),
            'shipped_at' => $this->shipped_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
            'note' => $this->note,
            'created_by' => $this->created_by,
            'creator_name' => $this->whenLoaded('createdBy', fn (): ?string => $this->createdBy?->name),
            'items' => StockTransferItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
