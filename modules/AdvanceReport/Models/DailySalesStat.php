<?php

namespace Modules\AdvanceReport\Models;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySalesStat extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'date',
        'vendor_id',
        'orders_count',
        'items_sold',
        'gross',
        'discount',
        'tax',
        'shipping',
        'refunds',
        'cost',
        'net',
        'profit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'orders_count' => 'integer',
            'items_sold' => 'integer',
            'gross' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'shipping' => 'decimal:2',
            'refunds' => 'decimal:2',
            'cost' => 'decimal:2',
            'net' => 'decimal:2',
            'profit' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
