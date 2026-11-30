<?php

namespace Modules\GeoLocale\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Services\LocationCache;

class CountryController extends Controller
{
    public function __construct(protected LocationCache $cache) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('locations.view'), 403);

        $countries = TableQuery::for(Country::query(), $request)
            ->search(['name', 'iso2', 'iso3', 'phone_code'])
            ->filters(['is_active'])
            ->sortable(['id', 'name', 'iso2', 'is_active'], 'name', 'asc')
            ->paginate();

        return Inertia::render('GeoLocale::Admin/Countries/Index', [
            'items' => $countries,
            'filters' => $request->only(['search', 'is_active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'iso2' => ['required', 'string', 'size:2', 'unique:countries,iso2'],
            'iso3' => ['required', 'string', 'size:3'],
            'phone_code' => ['required', 'string', 'max:10'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'is_active' => ['boolean'],
        ]);

        $validated['iso2'] = strtoupper($validated['iso2']);
        $validated['iso3'] = strtoupper($validated['iso3']);

        Country::query()->create($validated);
        $this->cache->bumpVersion();

        return back()->with('success', 'Country created.');
    }

    public function update(Request $request, Country $country): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'iso2' => ['required', 'string', 'size:2', Rule::unique('countries', 'iso2')->ignore($country)],
            'iso3' => ['required', 'string', 'size:3'],
            'phone_code' => ['required', 'string', 'max:10'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'is_active' => ['boolean'],
        ]);

        $validated['iso2'] = strtoupper($validated['iso2']);
        $validated['iso3'] = strtoupper($validated['iso3']);

        $country->update($validated);
        $this->cache->bumpVersion();

        return back()->with('success', 'Country updated.');
    }

    public function destroy(Request $request, Country $country): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.delete'), 403);

        $country->delete();
        $this->cache->bumpVersion();

        return back()->with('success', 'Country deleted.');
    }
}
