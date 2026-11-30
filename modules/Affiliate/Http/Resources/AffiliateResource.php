<?php

namespace Modules\Affiliate\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Affiliate\Models\Affiliate;

/** @mixin Affiliate */
class AffiliateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn (): ?array => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ] : null),
            'code' => $this->code,
            'referral_url' => url('/?ref='.$this->code),
            'commission_rate' => $this->commission_rate,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'clicks_count' => $this->whenCounted('clicks'),
            'referrals_count' => $this->whenCounted('referrals'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
