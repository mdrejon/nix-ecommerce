<?php

namespace App\Models;

use App\Enums\WithdrawalMethodType;
use App\Support\Traits\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WithdrawalMethod extends Model
{
    use BelongsToVendor;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'owner_type',
        'owner_id',
        'type',
        'details',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => WithdrawalMethodType::class,
            'details' => 'encrypted:array',
            'is_default' => 'boolean',
        ];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }
}
