<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\UnitRequest;
use App\Http\Resources\Catalog\UnitResource;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $units = Unit::query()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Units/Index', [
            'items' => UnitResource::collection($units),
        ]);
    }

    public function store(UnitRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        DB::transaction(function () use ($data, $isDefault): void {
            if ($isDefault) {
                Unit::query()->update(['is_default' => false]);
                $data['is_active'] = true;
            }

            Unit::query()->create($data);
        });

        return back()->with('success', 'Unit created.');
    }

    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        if ($unit->is_default && ! $isDefault) {
            return back()->withErrors([
                'is_default' => 'Please set another unit as default instead.',
            ]);
        }

        DB::transaction(function () use ($unit, $data, $isDefault): void {
            if ($isDefault) {
                Unit::query()->where('id', '!=', $unit->id)->update(['is_default' => false]);
                $data['is_active'] = true;
            }

            $unit->update($data);
        });

        return back()->with('success', 'Unit updated.');
    }

    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403);

        if ($unit->is_default) {
            return back()->withErrors([
                'unit' => 'The default unit cannot be deleted.',
            ]);
        }

        $inUse = DB::table('products')
            ->where('unit_id', $unit->id)
            ->whereNull('deleted_at')
            ->exists();

        if ($inUse && ! $request->boolean('confirm')) {
            return back()->withErrors([
                'unit' => 'Unit is assigned to products. Pass confirm=1 to detach and delete.',
            ]);
        }

        DB::transaction(function () use ($unit, $inUse): void {
            if ($inUse) {
                DB::table('products')->where('unit_id', $unit->id)->update(['unit_id' => null]);
            }

            $unit->delete();
        });

        return back()->with('success', 'Unit deleted.');
    }
}
