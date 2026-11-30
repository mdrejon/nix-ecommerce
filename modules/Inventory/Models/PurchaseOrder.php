<?php

namespace Modules\Inventory\Models;

use App\Enums\PaymentTerms;
use App\Enums\PurchaseStatus;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'supplier_id',
        'location_id',
        'number',
        'status',
        'currency',
        'payment_terms',
        'purchase_date',
        'arrival_date',
        'shipping_carrier',
        'tracking_number',
        'subtotal',
        'tax_total',
        'shipping_amount',
        'grand_total',
        'note',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PurchaseStatus::class,
            'payment_terms' => PaymentTerms::class,
            'purchase_date' => 'date',
            'arrival_date' => 'date',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function scopeForVendor(Builder $query, ?int $vendorId): Builder
    {
        if ($vendorId === null) {
            return $query->whereNull('vendor_id');
        }

        return $query->where('vendor_id', $vendorId);
    }
}
