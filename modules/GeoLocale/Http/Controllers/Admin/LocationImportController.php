<?php

namespace Modules\GeoLocale\Http\Controllers\Admin;

use App\Enums\TransferDirection;
use App\Enums\TransferStatus;
use App\Http\Controllers\Controller;
use App\Models\DataTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Jobs\ImportLocationsCsvJob;

class LocationImportController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('locations.view'), 403);

        $transfers = DataTransfer::query()
            ->whereIn('entity', ['countries', 'states', 'cities'])
            ->latest()
            ->limit(20)
            ->get();

        return Inertia::render('GeoLocale::Admin/Import', [
            'transfers' => $transfers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('locations.create'), 403);

        $validated = $request->validate([
            'entity' => ['required', Rule::in(['countries', 'states', 'cities'])],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('file')->store('imports/locations', 'local');

        $transfer = DataTransfer::query()->create([
            'user_id' => $request->user()->id,
            'direction' => TransferDirection::Import,
            'entity' => $validated['entity'],
            'file_path' => $path,
            'disk' => 'local',
            'status' => TransferStatus::Queued,
        ]);

        ImportLocationsCsvJob::dispatch($transfer);

        return back()->with('success', 'Location import queued.');
    }
}
