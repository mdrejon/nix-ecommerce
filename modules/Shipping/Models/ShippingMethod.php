<?php

namespace Modules\Shipping\Models;

use App\Support\Traits\BelongsToVendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shipping\Enums\FreeShippingRequirement;
use Modules\Shipping\Enums\ShippingCostType;
use Modules\Shipping\Enums\ShippingMethodType;

class ShippingMethod extends Model
{
    use BelongsToVendor;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'zone_id',
        'vendor_id',
        'type',
        'name',
        'cost',
        'cost_type',
        'is_taxable',
        'free_requirement',
        'min_amount',
        'class_costs',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ShippingMethodType::class,
            'cost' => 'decimal:2',
            'cost_type' => ShippingCostType::class,
            'is_taxable' => 'boolean',
            'free_requirement' => FreeShippingRequirement::class,
            'min_amount' => 'decimal:2',
            'class_costs' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'zone_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
