<?php

namespace App\Models;

use App\Enums\BrandStatus;
use App\Support\Traits\BelongsToVendor;
use App\Support\Traits\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\MediaManager\Models\Media;

class Brand extends Model
{
    use BelongsToVendor;
    use HasSlug;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'logo_id',
        'description',
        'website',
        'vendor_id',
        'status',
        'is_featured',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BrandStatus::class,
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', BrandStatus::Active);
    }
}
