<?php

namespace App\Models;

use App\Enums\AddressType;
use App\Enums\PlaceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;

class OrderAddress extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'type',
        'first_name',
        'last_name',
        'company_name',
        'email',
        'phone',
        'address_1',
        'address_2',
        'country_id',
        'country_name',
        'state_id',
        'state_name',
        'city_id',
        'city_name',
        'zip',
        'type_of_place',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AddressType::class,
            'type_of_place' => PlaceType::class,
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
