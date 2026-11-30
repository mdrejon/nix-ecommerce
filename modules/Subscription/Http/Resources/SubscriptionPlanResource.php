<?php

namespace Modules\Subscription\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Subscription\Models\SubscriptionPlan;

/**
 * @mixin SubscriptionPlan
 */
class SubscriptionPlanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => (float) $this->price,
            'interval' => $this->interval?->value ?? (string) $this->interval,
            'duration_days' => (int) $this->duration_days,
            'product_limit' => $this->product_limit !== null ? (int) $this->product_limit : null,
            'commission_rate' => $this->commission_rate !== null ? (float) $this->commission_rate : null,
            'features' => $this->features ?? [],
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
