<?php

namespace Modules\Inventory\Models;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;

class InventoryLocation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'country_id',
        'state_id',
        'city_id',
        'city_name',
        'zip',
        'is_default',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $location): void {
            if (blank($location->slug)) {
                $location->slug = static::generateUniqueSlug((string) $location->name, $location->vendor_id);
            }
        });
    }

    public static function generateUniqueSlug(string $name, ?int $vendorId = null, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'location';
        $slug = $base;
        $counter = 1;

        while (static::query()
            ->when($vendorId === null, fn (Builder $q) => $q->whereNull('vendor_id'), fn (Builder $q) => $q->where('vendor_id', $vendorId))
            ->when($ignoreId !== null, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $counter++;
            $slug = $base.'-'.$counter;
        }

        return $slug;
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class, 'location_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'location_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForVendor(Builder $query, ?int $vendorId): Builder
    {
        if ($vendorId === null) {
            return $query->whereNull('vendor_id');
        }

        return $query->where('vendor_id', $vendorId);
    }
}
