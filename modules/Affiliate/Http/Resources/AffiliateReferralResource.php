<?php

namespace Modules\Affiliate\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Affiliate\Models\AffiliateReferral;

/** @mixin AffiliateReferral */
class AffiliateReferralResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'affiliate_id' => $this->affiliate_id,
            'order_id' => $this->order_id,
            'order_amount' => (float) $this->order_amount,
            'commission' => (float) $this->commission,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'order' => $this->whenLoaded('order', fn (): ?array => $this->order ? [
                'id' => $this->order->id,
                'number' => $this->order->number,
                'placed_at' => $this->order->placed_at?->toIso8601String(),
            ] : null),
            'affiliate' => $this->whenLoaded('affiliate', fn (): ?array => $this->affiliate ? [
                'id' => $this->affiliate->id,
                'code' => $this->affiliate->code,
                'user_name' => $this->affiliate->user?->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
