<?php

namespace App\Support\Translations;

use App\Models\ModelTranslation;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasContentTranslations
{
    public function translations(): MorphMany
    {
        return $this->morphMany(ModelTranslation::class, 'translatable');
    }

    public function translated(string $field, ?string $locale = null): mixed
    {
        $targetLocale = $locale ?? app()->getLocale();
        $defaultLocale = config('app.locale', 'en');

        if ($targetLocale === $defaultLocale) {
            return $this->getAttribute($field);
        }

        $translations = $this->relationLoaded('translations')
            ? $this->getRelation('translations')
            : $this->translations()->where('locale', $targetLocale)->get();

        $match = $translations->first(
            fn (ModelTranslation $row): bool => $row->locale === $targetLocale && $row->field === $field
        );

        if ($match !== null && $match->value !== null && $match->value !== '') {
            return $match->value;
        }

        return $this->getAttribute($field);
    }

    public function setTranslation(string $field, string $locale, ?string $value): void
    {
        if ($value === null || $value === '') {
            $this->translations()
                ->where('locale', $locale)
                ->where('field', $field)
                ->delete();

            return;
        }

        $this->translations()->updateOrCreate(
            ['locale' => $locale, 'field' => $field],
            ['value' => $value],
        );
    }
}
