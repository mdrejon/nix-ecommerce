<?php

namespace App\Models;

use App\Enums\OrderStatusType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderStatus extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'type',
        'color',
        'sort_order',
        'is_default',
        'is_final',
        'notify_customer',
        'customer_can_cancel',
        'is_system',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrderStatusType::class,
            'sort_order' => 'integer',
            'is_default' => 'boolean',
            'is_final' => 'boolean',
            'notify_customer' => 'boolean',
            'customer_can_cancel' => 'boolean',
            'is_system' => 'boolean',
        ];
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
