<?php

namespace Modules\Inventory\Models;

use App\Enums\TransferStatusInv;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransfer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'number',
        'from_location_id',
        'to_location_id',
        'status',
        'shipping_carrier',
        'tracking_number',
        'arrival_date',
        'shipped_at',
        'received_at',
        'note',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TransferStatusInv::class,
            'arrival_date' => 'date',
            'shipped_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'from_location_id');
    }

    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'to_location_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function scopeForVendor(Builder $query, ?int $vendorId): Builder
    {
        if ($vendorId === null) {
            return $query->whereNull('vendor_id');
        }

        return $query->where('vendor_id', $vendorId);
    }
}
