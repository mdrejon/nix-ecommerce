<?php

namespace Modules\GeoLocale\Services;

use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Modules\GeoLocale\Models\Country;

class LocationResolver
{
    public function __construct(protected SettingsRepository $settings) {}

    public function resolveCountry(Request $request): ?Country
    {
        $detectByIp = (bool) $this->settings->get('geolocale.detect_by_ip', true);
        $cfCountry = $detectByIp ? strtoupper(trim((string) $request->header('CF-IPCountry', ''))) : '';

        if ($cfCountry !== '' && $cfCountry !== 'XX' && $cfCountry !== 'T1') {
            $detected = Country::query()->active()->where('iso2', $cfCountry)->first();
            if ($detected !== null) {
                return $detected;
            }
        }

        $defaultIso2 = strtoupper((string) $this->settings->get('geolocale.default_country', 'BD'));

        return Country::query()->active()->where('iso2', $defaultIso2)->first();
    }
}
