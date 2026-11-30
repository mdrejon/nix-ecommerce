<?php

namespace App\Models;

use App\Enums\BackorderPolicy;
use App\Enums\ProductRelationType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Enums\WarrantyType;
use App\Support\Media\HasMedia;
use App\Support\Traits\BelongsToVendor;
use App\Support\Traits\HasActivityLog;
use App\Support\Traits\HasSlug;
use App\Support\Translations\HasContentTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\MediaManager\Models\Media;

class Product extends Model
{
    use BelongsToVendor;
    use HasActivityLog;
    use HasContentTranslations;
    use HasMedia;
    use HasSlug;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleted(function (self $product): void {
            CartItem::query()->where('product_id', $product->id)->delete();
            Wishlist::query()->where('product_id', $product->id)->delete();
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'code',
        'name',
        'slug',
        'type',
        'is_virtual',
        'is_downloadable',
        'sku',
        'barcode',
        'brand_id',
        'unit_id',
        'short_description',
        'description',
        'thumbnail_id',
        'video_url',
        'regular_price',
        'sale_price',
        'sale_starts_at',
        'sale_ends_at',
        'cost_price',
        'min_price',
        'max_price',
        'external_url',
        'external_button_text',
        'tax_class_id',
        'shipping_class_id',
        'weight',
        'length',
        'width',
        'height',
        'manage_stock',
        'stock_qty',
        'stock_status',
        'backorders',
        'low_stock_threshold',
        'hide_stock',
        'sold_individually',
        'min_order_qty',
        'max_order_qty',
        'allow_cod',
        'estimated_delivery',
        'warranty_type',
        'warranty_period',
        'warranty_policy',
        'purchase_note',
        'available_from',
        'available_to',
        'channels',
        'download_limit',
        'download_expiry_days',
        'is_featured',
        'is_refundable',
        'refund_days',
        'reviews_enabled',
        'status',
        'rejection_reason',
        'published_at',
        'rating_avg',
        'rating_count',
        'total_sales',
        'views',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'meta_image_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => ProductStatus::class,
            'stock_status' => StockStatus::class,
            'backorders' => BackorderPolicy::class,
            'warranty_type' => WarrantyType::class,
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'available_from' => 'datetime',
            'available_to' => 'datetime',
            'published_at' => 'datetime',
            'channels' => 'array',
            'weight' => 'float',
            'length' => 'float',
            'width' => 'float',
            'height' => 'float',
            'rating_avg' => 'float',
            'is_virtual' => 'boolean',
            'is_downloadable' => 'boolean',
            'manage_stock' => 'boolean',
            'hide_stock' => 'boolean',
            'sold_individually' => 'boolean',
            'allow_cod' => 'boolean',
            'is_featured' => 'boolean',
            'is_refundable' => 'boolean',
            'reviews_enabled' => 'boolean',
            'stock_qty' => 'integer',
            'low_stock_threshold' => 'integer',
            'min_order_qty' => 'integer',
            'max_order_qty' => 'integer',
            'download_limit' => 'integer',
            'download_expiry_days' => 'integer',
            'refund_days' => 'integer',
            'rating_count' => 'integer',
            'total_sales' => 'integer',
            'views' => 'integer',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function thumbnail(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'thumbnail_id');
    }

    public function metaImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'meta_image_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product')->withPivot('is_primary');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'product_tag');
    }

    public function productAttributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('sort_order');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_attribute_values')->withPivot('attribute_id');
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class)->orderBy('sort_order')->orderBy('id');
    }

    public function relations(): HasMany
    {
        return $this->hasMany(ProductRelation::class)->orderBy('sort_order');
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_relations', 'product_id', 'related_product_id')
            ->wherePivot('type', ProductRelationType::Related->value)
            ->orderByPivot('sort_order');
    }

    public function upsells(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_relations', 'product_id', 'related_product_id')
            ->wherePivot('type', ProductRelationType::Upsell->value)
            ->orderByPivot('sort_order');
    }

    public function crossSells(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_relations', 'product_id', 'related_product_id')
            ->wherePivot('type', ProductRelationType::CrossSell->value)
            ->orderByPivot('sort_order');
    }

    public function groupItems(): HasMany
    {
        return $this->hasMany(ProductGroupItem::class, 'parent_product_id')->orderBy('sort_order');
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(ProductDownload::class);
    }

    public function customFieldValues(): MorphMany
    {
        return $this->morphMany(CustomFieldValue::class, 'entity');
    }

    /**
     * Build structured attribute & variation matrix payload for storefront/forms.
     *
     * @return array{attributes: list<array<string, mixed>>, variations: list<array<string, mixed>>}
     */
    public function variationMatrix(): array
    {
        $this->loadMissing(['productAttributes.attribute', 'attributeValues', 'variations.attributeValues', 'variations.image']);

        $groupedSelected = $this->attributeValues->groupBy('pivot.attribute_id');

        $attributes = $this->productAttributes
            ->where('used_for_variation', true)
            ->filter(fn (ProductAttribute $pa): bool => $pa->attribute !== null)
            ->map(function (ProductAttribute $pa) use ($groupedSelected): array {
                $attr = $pa->attribute;
                $values = ($groupedSelected->get($attr->id) ?? collect())
                    ->map(fn (AttributeValue $val): array => [
                        'id' => $val->id,
                        'label' => $val->value,
                        'color' => $val->color_code,
                    ])
                    ->values()
                    ->all();

                return [
                    'id' => $attr->id,
                    'name' => $attr->name,
                    'type' => $attr->type?->value ?? 'select',
                    'values' => $values,
                ];
            })
            ->values()
            ->all();

        $variations = $this->variations
            ->where('is_active', true)
            ->map(fn (ProductVariation $variation): array => [
                'id' => $variation->id,
                'value_ids' => $variation->attributeValues->pluck('id')->values()->all(),
                'values' => $variation->attributeValues
                    ->mapWithKeys(fn (AttributeValue $val): array => [(int) $val->pivot->attribute_id => $val->id])
                    ->all(),
                'price' => (float) $variation->regular_price,
                'sale_price' => $variation->sale_price !== null ? (float) $variation->sale_price : null,
                'effective_price' => $variation->effective_price,
                'in_stock' => $variation->stock_status !== StockStatus::OutOfStock && $variation->stock_qty > 0,
                'stock_qty' => (int) $variation->stock_qty,
                'image_url' => $variation->image?->url,
                'sku' => $variation->sku,
            ])
            ->values()
            ->all();

        return [
            'attributes' => $attributes,
            'variations' => $variations,
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('status', ProductStatus::Published)
            ->where(function (Builder $q): void {
                $q->whereNull('vendor_id')
                    ->orWhereHas('vendor', fn (Builder $v) => $v->where('status', VendorStatus::Active));
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('available_from')->orWhere('available_from', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('available_to')->orWhere('available_to', '>=', $now);
            });
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_status', '!=', StockStatus::OutOfStock);
    }

    public function getIsOnSaleAttribute(): bool
    {
        if ($this->sale_price === null) {
            return false;
        }

        if ((float) $this->sale_price >= (float) $this->regular_price) {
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

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->is_on_sale || (float) $this->regular_price <= 0) {
            return 0;
        }

        return (int) round((((float) $this->regular_price - (float) $this->sale_price) / (float) $this->regular_price) * 100);
    }
}
