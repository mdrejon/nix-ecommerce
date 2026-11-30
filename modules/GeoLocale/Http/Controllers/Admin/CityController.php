<?php

namespace Modules\GeoLocale\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Modules\GeoLocale\Services\LocationCache;

class CityController extends Controller
{
    public function __construct(protected LocationCache $cache) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('locations.view'), 403);

        $cities = TableQuery::for(City::query()->with(['country:id,name,iso2', 'state:id,name']), $request)
            ->search(['name'])
            ->filters(['country_id', 'state_id', 'is_active'])
            ->sortable(['id', 'name', 'state_id', 'is_active'], 'name', 'asc')
            ->paginate();

        return Inertia::render('GeoLocale::Admin/Cities/Index', [
            'items' => $cities,
            'filters' => $request->only(['search', 'country_id', 'state_id', 'is_active']),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'iso2']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.create'), 403);

        $validated = $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $state = State::query()->findOrFail($validated['state_id']);
        City::query()->create([
            'country_id' => $state->country_id,
            'state_id' => $state->id,
            'name' => $validated['name'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $this->cache->bumpVersion();

        return back()->with('success', 'City created.');
    }

    public function update(Request $request, City $city): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.edit'), 403);

        $validated = $request->validate([
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $state = State::query()->findOrFail($validated['state_id']);
        $city->update([
            'country_id' => $state->country_id,
            'state_id' => $state->id,
            'name' => $validated['name'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $this->cache->bumpVersion();

        return back()->with('success', 'City updated.');
    }

    public function destroy(Request $request, City $city): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.delete'), 403);

        $city->delete();
        $this->cache->bumpVersion();

        return back()->with('success', 'City deleted.');
    }
}
