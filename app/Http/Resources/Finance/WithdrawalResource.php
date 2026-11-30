<?php

namespace App\Http\Resources\Finance;

use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $owner = $this->owner;

        return [
            'id' => $this->id,
            'number' => $this->number,
            'vendor' => $owner instanceof Vendor ? [
                'id' => $owner->id,
                'name' => $owner->name,
                'slug' => $owner->slug,
            ] : null,
            'user' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ] : null,
            'amount' => (float) $this->amount,
            'fee' => (float) $this->fee,
            'net_amount' => (float) $this->net_amount,
            'currency' => $this->currency,
            'method_type' => $this->method_type?->value ?? (string) $this->method_type,
            'method_type_label' => $this->method_type?->label(),
            'method_details' => $this->method_details ?? [],
            'status' => $this->status?->value ?? (string) $this->status,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'admin_note' => $this->admin_note,
            'payout_reference' => $this->payout_reference,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
