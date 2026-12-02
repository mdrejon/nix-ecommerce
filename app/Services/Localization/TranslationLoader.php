<?php

namespace App\Services\Localization;

use App\Models\Translation;
use App\Support\SchemaState;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class TranslationLoader
{
    /**
     * Load JSON UI translations merged with DB overrides for the given locale.
     *
     * @return array<string, string>
     */
    public function forLocale(string $locale): array
    {
        return Cache::rememberForever($this->cacheKey($locale), function () use ($locale): array {
            $jsonPath = lang_path("{$locale}.json");
            $base = [];

            if (is_file($jsonPath)) {
                $decoded = json_decode((string) File::get($jsonPath), true);
                if (is_array($decoded)) {
                    $base = $decoded;
                }
            }

            if (! SchemaState::hasTable('translations')) {
                return $base;
            }

            $overrides = Translation::query()
                ->where('language_code', $locale)
                ->where('group', '*')
                ->pluck('value', 'key')
                ->all();

            return array_merge($base, $overrides);
        });
    }

    public function forget(string $locale): void
    {
        Cache::forget($this->cacheKey($locale));
    }

    protected function cacheKey(string $locale): string
    {
        return "translations:{$locale}";
    }
}
