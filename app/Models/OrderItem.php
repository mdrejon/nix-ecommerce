<?php

namespace App\Models;

use App\Support\Traits\BelongsToVendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use BelongsToVendor;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'sub_order_id',
        'vendor_id',
        'product_id',
        'variation_id',
        'product_name',
        'sku',
        'variation_label',
        'image_url',
        'qty',
        'unit_price',
        'cost_price',
        'subtotal',
        'discount',
        'tax',
        'total',
        'commission_rate',
        'commission_amount',
        'is_digital',
        'is_refundable',
        'refund_until',
        'shipped_qty',
        'refunded_qty',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'unit_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'commission_rate' => 'float',
            'commission_amount' => 'decimal:2',
            'is_digital' => 'boolean',
            'is_refundable' => 'boolean',
            'refund_until' => 'datetime',
            'shipped_qty' => 'integer',
            'refunded_qty' => 'integer',
            'meta' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'variation_id')->withTrashed();
    }

    public function downloadPermissions(): HasMany
    {
        return $this->hasMany(DownloadPermission::class);
    }
}
