<?php

namespace Modules\Inventory\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Inventory\Models\InventoryLocation;

/** @mixin InventoryLocation */
class InventoryLocationResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'country_id' => $this->country_id,
            'state_id' => $this->state_id,
            'city_id' => $this->city_id,
            'city_name' => $this->city_name,
            'zip' => $this->zip,
            'is_default' => (bool) $this->is_default,
            'is_active' => (bool) $this->is_active,
            'stocks_count' => $this->whenCounted('stocks'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
