<?php

namespace App\Models;

use App\Enums\VendorMemberRole;
use App\Enums\VendorStatus;
use App\Support\Traits\HasActivityLog;
use App\Support\Traits\HasSlug;
use App\Support\Translations\HasContentTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Modules\MediaManager\Models\Media;

class Vendor extends Model
{
    use HasActivityLog;
    use HasContentTranslations;
    use HasSlug;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'formal_name',
        'slug',
        'email',
        'phone',
        'website',
        'logo_id',
        'cover_id',
        'description',
        'address',
        'country_id',
        'state_id',
        'city_id',
        'city_name',
        'zip',
        'social_links',
        'status',
        'commission_rate',
        'is_featured',
        'is_verified',
        'rating_avg',
        'rating_count',
        'products_count',
        'approved_at',
        'meta_title',
        'meta_description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VendorStatus::class,
            'social_links' => 'array',
            'commission_rate' => 'float',
            'rating_avg' => 'float',
            'is_featured' => 'boolean',
            'is_verified' => 'boolean',
            'rating_count' => 'integer',
            'products_count' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'vendor_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function owner(): BelongsToMany
    {
        return $this->users()->wherePivot('role', VendorMemberRole::Owner->value);
    }

    public function staff(): BelongsToMany
    {
        return $this->users()->wherePivot('role', VendorMemberRole::Staff->value);
    }

    public function ownerUser(): ?User
    {
        return $this->owner()->first();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function wallet(): MorphOne
    {
        return $this->morphOne(Wallet::class, 'owner');
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_id');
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', VendorStatus::Active);
    }
}
