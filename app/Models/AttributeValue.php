<?php

namespace App\Models;

use App\Support\Translations\HasContentTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Modules\MediaManager\Models\Media;

class AttributeValue extends Model
{
    use HasContentTranslations;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'attribute_id',
        'value',
        'slug',
        'color_code',
        'image_id',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->slug)) {
                $model->slug = $model->generateScopedSlug((string) $model->value);
            }
        });
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function generateScopedSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'value';
        $candidate = $base;
        $counter = 2;

        while (self::query()
            ->where('attribute_id', $this->attribute_id)
            ->where('slug', $candidate)
            ->when($this->exists, fn ($q) => $q->where('id', '!=', $this->id))
            ->exists()) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }
}
