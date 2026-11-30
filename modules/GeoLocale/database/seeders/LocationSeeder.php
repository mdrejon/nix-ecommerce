<?php

namespace Modules\GeoLocale\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Modules\GeoLocale\Services\LocationCache;

/**
 * Seeds countries, divisions/states, and Bangladesh districts/cities from compact JSON files.
 *
 * Source dataset: dr5hn countries-states-cities-database (MIT License).
 */
class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $countriesData = json_decode((string) File::get(database_path('data/countries.json')), true) ?? [];
        $statesData = json_decode((string) File::get(database_path('data/states.json')), true) ?? [];
        $citiesData = json_decode((string) File::get(database_path('data/cities.json')), true) ?? [];

        if ($countriesData !== []) {
            $existingIso2 = Country::query()->pluck('id', 'iso2')->all();
            $toInsert = [];

            foreach ($countriesData as $row) {
                $iso2 = strtoupper((string) $row['iso2']);
                if (isset($existingIso2[$iso2])) {
                    continue;
                }

                $toInsert[] = [
                    'name' => mb_substr((string) $row['name'], 0, 100),
                    'iso2' => $iso2,
                    'iso3' => strtoupper(mb_substr((string) $row['iso3'], 0, 3)),
                    'phone_code' => mb_substr((string) $row['phone_code'], 0, 10),
                    'currency_code' => $row['currency_code'] ? mb_substr((string) $row['currency_code'], 0, 3) : null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($toInsert, 100) as $chunk) {
                DB::table('countries')->insert($chunk);
            }
        }

        $countryMap = Country::query()->pluck('id', 'iso2')->all();

        if ($statesData !== []) {
            $existingStates = State::query()
                ->get(['country_id', 'name'])
                ->mapWithKeys(fn (State $state): array => ["{$state->country_id}:{$state->name}" => true])
                ->all();

            $toInsert = [];

            foreach ($statesData as $row) {
                $countryId = $countryMap[strtoupper((string) $row['country_code'])] ?? null;
                if ($countryId === null) {
                    continue;
                }

                $name = mb_substr((string) $row['name'], 0, 100);
                if (isset($existingStates["{$countryId}:{$name}"])) {
                    continue;
                }

                $toInsert[] = [
                    'country_id' => $countryId,
                    'name' => $name,
                    'code' => isset($row['code']) && $row['code'] !== null ? mb_substr((string) $row['code'], 0, 10) : null,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($toInsert, 100) as $chunk) {
                DB::table('states')->insert($chunk);
            }
        }

        $stateMap = State::query()
            ->get(['id', 'country_id', 'name'])
            ->mapWithKeys(fn (State $state): array => ["{$state->country_id}:{$state->name}" => $state->id])
            ->all();

        if ($citiesData !== []) {
            $existingCities = City::query()
                ->get(['state_id', 'name'])
                ->mapWithKeys(fn (City $city): array => ["{$city->state_id}:{$city->name}" => true])
                ->all();

            $toInsert = [];

            foreach ($citiesData as $row) {
                $countryId = $countryMap[strtoupper((string) $row['country_code'])] ?? null;
                if ($countryId === null) {
                    continue;
                }

                $stateId = $stateMap["{$countryId}:{$row['state_name']}"] ?? null;
                if ($stateId === null) {
                    continue;
                }

                $name = mb_substr((string) $row['name'], 0, 100);
                if (isset($existingCities["{$stateId}:{$name}"])) {
                    continue;
                }

                $toInsert[] = [
                    'country_id' => $countryId,
                    'state_id' => $stateId,
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($toInsert, 100) as $chunk) {
                DB::table('cities')->insert($chunk);
            }
        }

        app(LocationCache::class)->bumpVersion();
    }
}
