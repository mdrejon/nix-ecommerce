<?php

namespace App\Support;

use App\Enums\SymbolPosition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Money
{
    /**
     * Round an amount to the specified decimal precision.
     */
    public static function round(float|int|string $amount, int $decimals = 2): float
    {
        return round((float) $amount, $decimals);
    }

    /**
     * Convert a default-currency amount using an exchange rate.
     */
    public static function convert(float|int|string $amount, float|int|string $exchangeRate, int $decimals = 2): float
    {
        return static::round(((float) $amount) * ((float) $exchangeRate), $decimals);
    }

    /**
     * Format an amount stored in the default currency for display.
     *
     * @param  array<string, mixed>|object|string|null  $currency
     */
    public static function format(float|int|string $amount, array|object|string|null $currency = null, bool $convert = true): string
    {
        $resolved = static::resolveCurrency($currency);

        $decimals = (int) ($resolved['decimal_places'] ?? 2);
        $rate = (float) ($resolved['exchange_rate'] ?? 1);
        $symbol = (string) ($resolved['custom_symbol'] ?: ($resolved['symbol'] ?? '৳'));
        $position = (string) ($resolved['symbol_position'] ?? SymbolPosition::Before->value);
        $thousand = (string) ($resolved['thousand_separator'] ?? ',');

        $numeric = $convert ? static::convert($amount, $rate, $decimals) : static::round($amount, $decimals);
        $negative = $numeric < 0;
        $formattedNumber = number_format(abs($numeric), $decimals, '.', $thousand);

        $formatted = match ($position) {
            SymbolPosition::After->value => $formattedNumber.$symbol,
            SymbolPosition::BeforeSpace->value => $symbol.' '.$formattedNumber,
            SymbolPosition::AfterSpace->value => $formattedNumber.' '.$symbol,
            default => $symbol.$formattedNumber,
        };

        return $negative ? '-'.$formatted : $formatted;
    }

    /**
     * Resolve currency metadata from array, model/object, currency code, or defaults.
     *
     * @param  array<string, mixed>|object|string|null  $currency
     * @return array<string, mixed>
     */
    protected static function resolveCurrency(array|object|string|null $currency): array
    {
        if (is_array($currency)) {
            return $currency;
        }

        if (is_object($currency)) {
            return [
                'code' => $currency->code ?? 'BDT',
                'symbol' => $currency->symbol ?? '৳',
                'custom_symbol' => $currency->custom_symbol ?? null,
                'exchange_rate' => $currency->exchange_rate ?? 1,
                'symbol_position' => ($currency->symbol_position instanceof SymbolPosition
                    ? $currency->symbol_position->value
                    : ($currency->symbol_position ?? 'before')),
                'decimal_places' => $currency->decimal_places ?? 2,
            ];
        }

        if (Schema::hasTable('currencies')) {
            $query = DB::table('currencies');
            $row = is_string($currency) && $currency !== ''
                ? $query->where('code', strtoupper($currency))->first()
                : $query->where('is_default', true)->first();

            if ($row !== null) {
                return [
                    'code' => $row->code,
                    'symbol' => $row->symbol,
                    'custom_symbol' => $row->custom_symbol,
                    'exchange_rate' => $row->exchange_rate,
                    'symbol_position' => $row->symbol_position,
                    'decimal_places' => $row->decimal_places,
                ];
            }
        }

        return [
            'code' => 'BDT',
            'symbol' => '৳',
            'custom_symbol' => null,
            'exchange_rate' => 1,
            'symbol_position' => SymbolPosition::Before->value,
            'decimal_places' => 2,
        ];
    }
}
