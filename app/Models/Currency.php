<?php

namespace App\Models;

use App\Enums\SymbolPosition;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'symbol',
        'custom_symbol',
        'exchange_rate',
        'symbol_position',
        'decimal_places',
        'is_default',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exchange_rate' => 'float',
            'symbol_position' => SymbolPosition::class,
            'decimal_places' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getDisplaySymbolAttribute(): string
    {
        return (string) ($this->custom_symbol ?: $this->symbol);
    }
}
