<?php

namespace App\Http\Resources\Finance;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'wallet_id' => $this->wallet_id,
            'vendor' => $this->vendor ? [
                'id' => $this->vendor->id,
                'name' => $this->vendor->name,
            ] : null,
            'user' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ] : null,
            'type' => $this->type?->value ?? (string) $this->type,
            'type_label' => $this->type?->label(),
            'type_color' => $this->type?->color(),
            'direction' => $this->direction?->value ?? (string) $this->direction,
            'direction_label' => $this->direction?->label(),
            'amount' => (float) $this->amount,
            'balance_after' => $this->balance_after !== null ? (float) $this->balance_after : null,
            'currency' => $this->currency,
            'status' => $this->status?->value ?? (string) $this->status,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'description' => $this->description,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
