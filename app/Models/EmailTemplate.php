<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'subject',
        'body',
        'variables',
        'language_code',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function resolveForEvent(string $slug, string $languageCode = 'en'): ?self
    {
        $localized = static::query()
            ->where('slug', $slug)
            ->where('language_code', $languageCode)
            ->where('is_active', true)
            ->first();

        if ($localized !== null) {
            return $localized;
        }

        return static::query()
            ->where('slug', $slug)
            ->where('language_code', 'en')
            ->where('is_active', true)
            ->first();
    }
}
