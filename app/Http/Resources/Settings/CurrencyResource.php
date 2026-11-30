<?php

namespace App\Http\Resources\Settings;

use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Currency
 */
class CurrencyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'symbol' => $this->symbol,
            'custom_symbol' => $this->custom_symbol,
            'display_symbol' => $this->display_symbol,
            'exchange_rate' => (float) $this->exchange_rate,
            'symbol_position' => $this->symbol_position?->value,
            'decimal_places' => (int) $this->decimal_places,
            'is_default' => (bool) $this->is_default,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
