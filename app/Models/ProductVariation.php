<?php

namespace App\Models;

use App\Enums\StockStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\MediaManager\Models\Media;

class ProductVariation extends Model
{
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'regular_price',
        'sale_price',
        'sale_starts_at',
        'sale_ends_at',
        'cost_price',
        'stock_qty',
        'stock_status',
        'weight',
        'length',
        'width',
        'height',
        'image_id',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'stock_status' => StockStatus::class,
            'stock_qty' => 'integer',
            'sort_order' => 'integer',
            'weight' => 'float',
            'length' => 'float',
            'width' => 'float',
            'height' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_variation_values', 'variation_id', 'attribute_value_id')
            ->withPivot('attribute_id');
    }

    public function getIsOnSaleAttribute(): bool
    {
        if ($this->sale_price === null || (float) $this->sale_price >= (float) $this->regular_price) {
            return false;
        }

        $now = now();

        if ($this->sale_starts_at !== null && $this->sale_starts_at->isAfter($now)) {
            return false;
        }

        if ($this->sale_ends_at !== null && $this->sale_ends_at->isBefore($now)) {
            return false;
        }

        return true;
    }

    public function getEffectivePriceAttribute(): float
    {
        return $this->is_on_sale ? (float) $this->sale_price : (float) $this->regular_price;
    }
}
