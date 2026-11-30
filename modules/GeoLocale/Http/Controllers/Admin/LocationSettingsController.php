<?php

namespace Modules\GeoLocale\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;

class LocationSettingsController extends Controller
{
    /**
     * Address fields defined in DATABASE_STRUCTURE §10.
     *
     * @var list<string>
     */
    private const ADDRESS_FIELDS = [
        'first_name',
        'last_name',
        'company_name',
        'email_address',
        'phone',
        'street_address_1',
        'street_address_2',
        'country',
        'state',
        'city',
        'zip',
        'type_of_place',
    ];

    public function __construct(protected SettingsRepository $settings) {}

    public function editGeolocale(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        return Inertia::render('GeoLocale::Admin/Settings/Geolocale', [
            'settings' => $this->settings->group('geolocale'),
            'countries' => Country::query()->active()->orderBy('name')->get(['id', 'name', 'iso2']),
        ]);
    }

    public function updateGeolocale(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'default_country' => ['required', 'string', 'size:2'],
            'detect_by_ip' => ['required', 'boolean'],
        ]);

        $this->settings->set('geolocale.default_country', strtoupper($validated['default_country']));
        $this->settings->set('geolocale.detect_by_ip', (bool) $validated['detect_by_ip']);

        return back()->with('success', 'GeoLocale settings updated.');
    }

    public function editAddress(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        return Inertia::render('GeoLocale::Admin/Settings/Address', [
            'settings' => $this->settings->group('address'),
            'fields' => self::ADDRESS_FIELDS,
        ]);
    }

    public function updateAddress(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $rules = [
            'city_input_type' => ['nullable', Rule::in(['dropdown', 'text'])],
        ];

        foreach (self::ADDRESS_FIELDS as $field) {
            $rules["{$field}_visible"] = ['boolean'];
            $rules["{$field}_required"] = ['boolean'];
        }

        $validated = $request->validate($rules);

        foreach ($validated as $key => $value) {
            $this->settings->set("address.{$key}", $value);
        }

        return back()->with('success', 'Address settings updated.');
    }
}
