<?php

namespace Modules\GeoLocale\Services;

use Illuminate\Support\Facades\Cache;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;

class LocationCache
{
    protected const VERSION_KEY = 'geolocale:version';

    /**
     * @return list<array<string, mixed>>
     */
    public function countries(): array
    {
        $version = $this->version();

        return Cache::rememberForever("geolocale:v{$version}:countries", fn (): array => Country::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'iso2', 'iso3', 'phone_code', 'currency_code'])
            ->toArray());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function states(int $countryId): array
    {
        $version = $this->version();

        return Cache::rememberForever("geolocale:v{$version}:states:{$countryId}", fn (): array => State::query()
            ->active()
            ->where('country_id', $countryId)
            ->orderBy('name')
            ->get(['id', 'country_id', 'name', 'code'])
            ->toArray());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cities(int $stateId): array
    {
        $version = $this->version();

        return Cache::rememberForever("geolocale:v{$version}:cities:{$stateId}", fn (): array => City::query()
            ->active()
            ->where('state_id', $stateId)
            ->orderBy('name')
            ->get(['id', 'country_id', 'state_id', 'name'])
            ->toArray());
    }

    public function bumpVersion(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
    }

    protected function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
