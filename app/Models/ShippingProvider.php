<?php

namespace App\Models;

use App\Support\Traits\BelongsToVendor;
use App\Support\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\MediaManager\Models\Media;

class ShippingProvider extends Model
{
    use BelongsToVendor;
    use HasSlug;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'tracking_url',
        'tracking_url_method',
        'logo_id',
        'vendor_id',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function buildTrackingUrl(?string $trackingNumber): ?string
    {
        if (! is_string($this->tracking_url) || $this->tracking_url === '' || ! is_string($trackingNumber) || $trackingNumber === '') {
            return $this->tracking_url;
        }

        return str_replace(['{tracking_number}', '{code}'], urlencode($trackingNumber), $this->tracking_url);
    }
}
