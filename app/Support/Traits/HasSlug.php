<?php

namespace App\Support\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->{$model->slugColumn()})) {
                $model->{$model->slugColumn()} = $model->generateUniqueSlug($model->slugSourceValue());
            }
        });
    }

    public function slugColumn(): string
    {
        return 'slug';
    }

    public function slugSourceColumn(): string
    {
        return property_exists($this, 'slugSource') ? $this->slugSource : 'name';
    }

    protected function slugSourceValue(): string
    {
        $source = $this->getAttribute($this->slugSourceColumn()) ?? $this->getAttribute('title') ?? 'item';

        return (string) $source;
    }

    public function generateUniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'item';
        $column = $this->slugColumn();
        $candidate = $base;
        $counter = 2;

        while ($this->slugExists($column, $candidate)) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    protected function slugExists(string $column, string $slug): bool
    {
        $query = static::query()->where($column, $slug);

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class), true)) {
            $query->withTrashed();
        }

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        return $query->exists();
    }
}
