<?php

namespace Database\Seeders;

use App\Enums\TextDirection;
use App\Models\Language;
use App\Support\Settings\SharedSettingsBuilder;
use Illuminate\Database\Seeder;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'name' => 'English',
                'code' => 'en',
                'flag' => '🇺🇸',
                'direction' => TextDirection::Ltr,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Bengali',
                'code' => 'bn',
                'flag' => '🇧🇩',
                'direction' => TextDirection::Ltr,
                'is_default' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Arabic',
                'code' => 'ar',
                'flag' => '🇸🇦',
                'direction' => TextDirection::Rtl,
                'is_default' => false,
                'is_active' => false,
            ],
        ];

        foreach ($rows as $row) {
            Language::query()->updateOrCreate(['code' => $row['code']], $row);
        }

        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();
    }
}
