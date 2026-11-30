<?php

namespace Modules\Affiliate\Models;

use App\Enums\AffiliateStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Affiliate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'code',
        'commission_rate',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'commission_rate' => 'float',
            'status' => AffiliateStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(AffiliateReferral::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', AffiliateStatus::Active->value);
    }
}
