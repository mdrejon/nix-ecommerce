<?php

namespace App\Http\Resources\Customers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'is_verified' => $this->email_verified_at !== null || $this->phone_verified_at !== null,
            'orders_count' => (int) ($this->orders_count ?? 0),
            'total_spent' => (float) ($this->total_spent ?? 0),
            'created_by_vendor' => isset($this->created_by_vendor) ? (bool) $this->created_by_vendor : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
