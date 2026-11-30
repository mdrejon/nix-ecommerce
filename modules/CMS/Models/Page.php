<?php

namespace Modules\CMS\Models;

use App\Enums\PageType;
use App\Models\Vendor;
use App\Support\Traits\BelongsToVendor;
use App\Support\Traits\HasSlug;
use App\Support\Translations\HasContentTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\MediaManager\Models\Media;

class Page extends Model
{
    use BelongsToVendor;
    use HasContentTranslations;
    use HasSlug;
    use SoftDeletes;

    public string $slugSource = 'title';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'type',
        'title',
        'slug',
        'content',
        'layout',
        'is_active',
        'is_default_home',
        'meta_title',
        'meta_description',
        'meta_image_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PageType::class,
            'is_active' => 'boolean',
            'is_default_home' => 'boolean',
        ];
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function metaImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'meta_image_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected function slugExists(string $column, string $slug): bool
    {
        return self::withTrashed()
            ->where($column, $slug)
            ->when(
                $this->vendor_id === null,
                fn (Builder $q) => $q->whereNull('vendor_id'),
                fn (Builder $q) => $q->where('vendor_id', $this->vendor_id),
            )
            ->when($this->exists, fn (Builder $q) => $q->where('id', '!=', $this->id))
            ->exists();
    }
}
