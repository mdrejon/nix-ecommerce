<?php

namespace Database\Seeders;

use App\Enums\SymbolPosition;
use App\Models\Currency;
use App\Support\Settings\SharedSettingsBuilder;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'name' => 'Bangladeshi Taka',
                'code' => 'BDT',
                'symbol' => '৳',
                'exchange_rate' => 1,
                'symbol_position' => SymbolPosition::Before,
                'decimal_places' => 2,
                'is_default' => true,
                'is_active' => true,
            ],
            [
                'name' => 'US Dollar',
                'code' => 'USD',
                'symbol' => '$',
                'exchange_rate' => 0.0085,
                'symbol_position' => SymbolPosition::Before,
                'decimal_places' => 2,
                'is_default' => false,
                'is_active' => true,
            ],
        ];

        foreach ($rows as $row) {
            Currency::query()->updateOrCreate(['code' => $row['code']], $row);
        }

        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();
    }
}
