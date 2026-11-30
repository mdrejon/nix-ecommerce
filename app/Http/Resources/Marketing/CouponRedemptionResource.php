<?php

namespace App\Http\Resources\Marketing;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CouponRedemptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'coupon_id' => $this->coupon_id,
            'coupon_code' => $this->coupon?->code,
            'coupon_name' => $this->coupon?->name,
            'user_id' => $this->user_id,
            'customer_name' => $this->user?->name,
            'customer_email' => $this->user?->email,
            'order_id' => $this->order_id,
            'sub_order_id' => $this->sub_order_id,
            'discount_amount' => (float) $this->discount_amount,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
