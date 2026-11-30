<?php

namespace Modules\Tax\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;

class TaxRate extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'tax_class_id',
        'name',
        'country_id',
        'state_id',
        'city',
        'postcode',
        'rate',
        'priority',
        'is_compound',
        'applies_to_shipping',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate' => 'float',
            'priority' => 'integer',
            'is_compound' => 'boolean',
            'applies_to_shipping' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }
}
