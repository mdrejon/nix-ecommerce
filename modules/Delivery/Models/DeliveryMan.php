<?php

namespace Modules\Delivery\Models;

use App\Enums\LicenseStatus;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryMan extends Model
{
    protected $table = 'delivery_men';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'vendor_id',
        'address',
        'license_number',
        'license_status',
        'commission_flat',
        'commission_percent',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'license_status' => LicenseStatus::class,
            'commission_flat' => 'decimal:2',
            'commission_percent' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
