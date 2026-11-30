<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\SymbolPosition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\CurrencyRequest;
use App\Http\Resources\Settings\CurrencyResource;
use App\Models\Currency;
use App\Support\Settings\SharedSettingsBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CurrencyController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $currencies = Currency::query()
            ->orderByDesc('is_default')
            ->orderBy('code')
            ->get();

        return Inertia::render('Admin/Settings/Currencies', [
            'currencies' => CurrencyResource::collection($currencies),
            'symbolPositions' => SymbolPosition::options(),
        ]);
    }

    public function store(CurrencyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        DB::transaction(function () use ($data, $isDefault): void {
            if ($isDefault) {
                Currency::query()->update(['is_default' => false]);
                $data['exchange_rate'] = 1;
                $data['is_active'] = true;
            }

            Currency::query()->create($data);
        });

        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();

        return back()->with('success', 'Currency created.');
    }

    public function update(CurrencyRequest $request, Currency $currency): RedirectResponse
    {
        $data = $request->validated();
        $isDefault = (bool) ($data['is_default'] ?? false);

        if ($currency->is_default && ! $isDefault) {
            return back()->withErrors([
                'is_default' => 'Please set another currency as default instead of unsetting the active default.',
            ]);
        }

        DB::transaction(function () use ($currency, $data, $isDefault): void {
            if ($isDefault) {
                Currency::query()->where('id', '!=', $currency->id)->update(['is_default' => false]);
                $data['exchange_rate'] = 1;
                $data['is_active'] = true;
            }

            $currency->update($data);
        });

        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();

        return back()->with('success', 'Currency updated.');
    }

    public function destroy(Request $request, Currency $currency): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        if ($currency->is_default) {
            return back()->withErrors([
                'currency' => 'The default currency cannot be deleted.',
            ]);
        }

        $currency->delete();
        SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();

        return back()->with('success', 'Currency deleted.');
    }
}
