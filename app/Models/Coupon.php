<?php

namespace App\Models;

use App\Enums\CouponScope;
use App\Enums\DiscountType;
use App\Support\Traits\BelongsToVendor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Coupon extends Model
{
    use BelongsToVendor;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'name',
        'code',
        'description',
        'discount_type',
        'discount_amount',
        'max_discount_amount',
        'min_spend',
        'allow_free_shipping',
        'usage_limit',
        'usage_limit_per_user',
        'used_count',
        'applies_to',
        'starts_at',
        'ends_at',
        'is_active',
        'is_public',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'applies_to' => CouponScope::class,
            'discount_amount' => 'decimal:2',
            'max_discount_amount' => 'decimal:2',
            'min_spend' => 'decimal:2',
            'allow_free_shipping' => 'boolean',
            'usage_limit' => 'integer',
            'usage_limit_per_user' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $coupon): void {
            $coupon->code = strtoupper(trim((string) $coupon->code));
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(CouponItem::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function scopeScheduledActive(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $now = $at ?? now();

        return $query
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function isWithinSchedule(?CarbonInterface $at = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = $at ?? now();

        if ($this->starts_at !== null && $this->starts_at->isAfter($now)) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isBefore($now)) {
            return false;
        }

        return true;
    }

    /**
     * Sync included and excluded morph targets (`coupon_items`) atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function syncScopeItems(array $data): void
    {
        $rows = [];
        $mapping = [
            'product_ids' => ['product', false],
            'excluded_product_ids' => ['product', true],
            'category_ids' => ['category', false],
            'excluded_category_ids' => ['category', true],
            'vendor_ids' => ['vendor', false],
        ];

        foreach ($mapping as $key => [$type, $excluded]) {
            foreach (array_unique(array_map('intval', (array) ($data[$key] ?? []))) as $id) {
                if ($id > 0) {
                    $rows[] = [
                        'coupon_id' => $this->id,
                        'item_type' => $type,
                        'item_id' => $id,
                        'is_excluded' => $excluded,
                    ];
                }
            }
        }

        DB::transaction(function () use ($rows): void {
            $this->items()->delete();
            if ($rows !== []) {
                CouponItem::query()->insert($rows);
            }
        });
    }
}
