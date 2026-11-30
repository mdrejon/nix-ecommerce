<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\MediaManager\Models\Media;

class PaymentGateway extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'module',
        'is_active',
        'is_sandbox',
        'credentials',
        'instructions',
        'logo_id',
        'min_amount',
        'max_amount',
        'allowed_roles',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_sandbox' => 'boolean',
            'credentials' => 'encrypted:array',
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'allowed_roles' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_id');
    }
}
