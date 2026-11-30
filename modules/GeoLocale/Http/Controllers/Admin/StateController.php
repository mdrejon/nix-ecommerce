<?php

namespace Modules\GeoLocale\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;
use Modules\GeoLocale\Services\LocationCache;

class StateController extends Controller
{
    public function __construct(protected LocationCache $cache) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('locations.view'), 403);

        $states = TableQuery::for(State::query()->with('country:id,name,iso2'), $request)
            ->search(['name', 'code'])
            ->filters(['country_id', 'is_active'])
            ->sortable(['id', 'name', 'country_id', 'is_active'], 'name', 'asc')
            ->paginate();

        return Inertia::render('GeoLocale::Admin/States/Index', [
            'items' => $states,
            'filters' => $request->only(['search', 'country_id', 'is_active']),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name', 'iso2']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.create'), 403);

        $validated = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:10'],
            'is_active' => ['boolean'],
        ]);

        State::query()->create($validated);
        $this->cache->bumpVersion();

        return back()->with('success', 'State created.');
    }

    public function update(Request $request, State $state): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.edit'), 403);

        $validated = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:10'],
            'is_active' => ['boolean'],
        ]);

        $state->update($validated);
        $this->cache->bumpVersion();

        return back()->with('success', 'State updated.');
    }

    public function destroy(Request $request, State $state): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.delete'), 403);

        $state->delete();
        $this->cache->bumpVersion();

        return back()->with('success', 'State deleted.');
    }
}
