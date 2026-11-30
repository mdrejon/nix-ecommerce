<?php

namespace App\Models;

use App\Enums\CategoryViewMode;
use App\Observers\CategoryObserver;
use App\Support\Traits\HasSlug;
use App\Support\Translations\HasContentTranslations;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\MediaManager\Models\Media;

#[ObservedBy([CategoryObserver::class])]
class Category extends Model
{
    use HasContentTranslations;
    use HasSlug;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'icon_id',
        'image_id',
        'banner_id',
        'depth',
        'path',
        'sort_order',
        'view_mode',
        'is_active',
        'is_featured',
        'is_searchable',
        'show_in_menu',
        'commission_rate',
        'meta_title',
        'meta_description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'view_mode' => CategoryViewMode::class,
            'depth' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_searchable' => 'boolean',
            'show_in_menu' => 'boolean',
            'commission_rate' => 'float',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function icon(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'icon_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function banner(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'banner_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Return ordered ancestor Category models from root to direct parent.
     *
     * @return Collection<int, Category>
     */
    public function ancestors(): Collection
    {
        $ids = array_values(array_filter(
            array_map('intval', explode('/', (string) $this->path)),
            fn (int $id): bool => $id > 0 && $id !== $this->id,
        ));

        if ($ids === []) {
            return new Collection;
        }

        return self::query()
            ->whereIn('id', $ids)
            ->orderBy('depth')
            ->get();
    }

    /**
     * Return IDs of all descendants (optionally including this category itself).
     *
     * @return list<int>
     */
    public function descendantIds(bool $includeSelf = false): array
    {
        if ($this->path === '') {
            return $includeSelf ? [$this->id] : [];
        }

        $prefix = $this->path.'/';

        $ids = self::query()
            ->where('path', 'like', $prefix.'%')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($includeSelf) {
            array_unshift($ids, (int) $this->id);
        }

        return array_values(array_unique($ids));
    }

    public function wouldCreateCycle(?int $newParentId): bool
    {
        if ($newParentId === null || ! $this->exists) {
            return false;
        }

        if ($newParentId === (int) $this->id) {
            return true;
        }

        return in_array($newParentId, $this->descendantIds(), true);
    }
}
