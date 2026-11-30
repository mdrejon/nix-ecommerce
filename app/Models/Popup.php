<?php

namespace App\Models;

use App\Enums\PopupFrequency;
use App\Enums\PopupPosition;
use App\Enums\PopupType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\MediaManager\Models\Media;

class Popup extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'title',
        'content',
        'image_id',
        'logo_id',
        'button_title',
        'button_link',
        'page_link',
        'pages',
        'position',
        'width',
        'height',
        'delay_seconds',
        'frequency',
        'login_enabled',
        'design',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PopupType::class,
            'position' => PopupPosition::class,
            'frequency' => PopupFrequency::class,
            'pages' => 'array',
            'design' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'delay_seconds' => 'integer',
            'login_enabled' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_id');
    }

    public function scopeScheduledActive(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $now = $at ?? Carbon::now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function isWithinSchedule(?CarbonInterface $at = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = $at ?? Carbon::now();

        if ($this->starts_at !== null && $this->starts_at->greaterThan($now)) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->lessThan($now)) {
            return false;
        }

        return true;
    }

    /**
     * @param  list<string>  $pageKeys
     */
    public function matchesPage(array $pageKeys, string $path = '/'): bool
    {
        $normalizedPath = '/'.ltrim(trim($path), '/');

        if (is_string($this->page_link) && $this->page_link !== '') {
            $targetPath = '/'.ltrim((string) (parse_url($this->page_link, PHP_URL_PATH) ?: $this->page_link), '/');
            if ($targetPath === $normalizedPath) {
                return true;
            }
        }

        $pages = $this->pages ?? [];

        if ($pages === []) {
            return false;
        }

        if (in_array('*', $pages, true)) {
            return true;
        }

        foreach ($pageKeys as $key) {
            if (in_array($key, $pages, true)) {
                return true;
            }
        }

        return false;
    }
}
