<?php

namespace Modules\Subscription\Models;

use App\Enums\SubscriptionInterval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SubscriptionPlan extends Model
{
    protected $table = 'subscription_plans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'price',
        'interval',
        'duration_days',
        'product_limit',
        'commission_rate',
        'features',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'interval' => SubscriptionInterval::class,
            'duration_days' => 'integer',
            'product_limit' => 'integer',
            'commission_rate' => 'decimal:2',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SubscriptionPlan $plan): void {
            if (! is_string($plan->slug) || $plan->slug === '') {
                $base = Str::slug((string) $plan->name) ?: 'plan';
                $slug = $base;
                $i = 1;
                while (static::query()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $plan->slug = $slug;
            }
        });
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(VendorSubscription::class, 'plan_id');
    }
}
