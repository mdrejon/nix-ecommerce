<?php

namespace Modules\Delivery\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Delivery\Models\DeliveryMan;

/** @mixin DeliveryMan */
class DeliveryManResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'vendor_id' => $this->vendor_id,
            'name' => $this->whenLoaded('user', fn (): ?string => $this->user?->name),
            'email' => $this->whenLoaded('user', fn (): ?string => $this->user?->email),
            'phone' => $this->whenLoaded('user', fn (): ?string => $this->user?->phone),
            'gender' => $this->whenLoaded('user', fn (): mixed => $this->user?->gender?->value ?? $this->user?->gender),
            'vendor_name' => $this->whenLoaded('vendor', fn (): ?string => $this->vendor?->name),
            'address' => $this->address,
            'license_number' => $this->license_number,
            'license_status' => [
                'value' => $this->license_status->value,
                'label' => $this->license_status->label(),
                'color' => $this->license_status->color(),
            ],
            'commission_flat' => $this->commission_flat !== null ? (float) $this->commission_flat : null,
            'commission_percent' => $this->commission_percent,
            'is_active' => (bool) $this->is_active,
            'assignments_count' => $this->whenCounted('assignments'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
