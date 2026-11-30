<?php

namespace Modules\Tax\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;
use Modules\Tax\Models\TaxClass;
use Modules\Tax\Models\TaxRate;

class TaxController extends Controller
{
    public function index(Request $request, SettingsRepository $settings): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $classes = TaxClass::query()
            ->with(['rates.country:id,name', 'rates.state:id,name'])
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return Inertia::render('Tax::Admin/Taxes/Index', [
            'classes' => $classes,
            'countries' => Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'settings' => [
                'enabled' => (bool) $settings->get('tax.enabled', false),
                'prices_include_tax' => (bool) $settings->get('tax.prices_include_tax', false),
                'calculate_based_on' => (string) $settings->get('tax.calculate_based_on', 'shipping'),
                'shipping_tax_class' => $settings->get('tax.shipping_tax_class'),
                'rounding' => (string) $settings->get('tax.rounding', 'per_line'),
                'display_totals' => (string) $settings->get('tax.display_totals', 'itemized'),
            ],
        ]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:tax_classes,slug'],
            'is_default' => ['boolean'],
        ]);

        DB::transaction(function () use ($data): void {
            if (! empty($data['is_default'])) {
                TaxClass::query()->update(['is_default' => false]);
            }

            TaxClass::query()->create($data);
        });

        return back()->with('success', __('Tax class created.'));
    }

    public function updateClass(Request $request, TaxClass $taxClass): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('tax_classes', 'slug')->ignore($taxClass->id)],
            'is_default' => ['boolean'],
        ]);

        DB::transaction(function () use ($taxClass, $data): void {
            if (! empty($data['is_default'])) {
                TaxClass::query()->where('id', '!=', $taxClass->id)->update(['is_default' => false]);
            }

            $taxClass->update($data);
        });

        return back()->with('success', __('Tax class updated.'));
    }

    public function destroyClass(Request $request, TaxClass $taxClass): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $taxClass->delete();

        return back()->with('success', __('Tax class deleted.'));
    }

    public function storeRate(Request $request, TaxClass $taxClass): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $data = $this->validateRate($request);
        $data['tax_class_id'] = $taxClass->id;

        TaxRate::query()->create($data);

        return back()->with('success', __('Tax rate created.'));
    }

    public function updateRate(Request $request, TaxRate $rate): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $rate->update($this->validateRate($request));

        return back()->with('success', __('Tax rate updated.'));
    }

    public function destroyRate(Request $request, TaxRate $rate): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $rate->delete();

        return back()->with('success', __('Tax rate deleted.'));
    }

    public function updateSettings(Request $request, SettingsRepository $settings): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'enabled' => ['boolean'],
            'prices_include_tax' => ['boolean'],
            'calculate_based_on' => ['required', Rule::in(['shipping', 'billing', 'store'])],
            'shipping_tax_class' => ['nullable', 'integer', 'exists:tax_classes,id'],
            'rounding' => ['required', Rule::in(['per_line', 'subtotal'])],
            'display_totals' => ['required', Rule::in(['itemized', 'single'])],
        ]);

        foreach ($validated as $key => $value) {
            $settings->set("tax.{$key}", $value);
        }

        return back()->with('success', __('Tax settings updated.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateRate(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'city' => ['nullable', 'string', 'max:100'],
            'postcode' => ['nullable', 'string', 'max:50'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'priority' => ['nullable', 'integer', 'min:1'],
            'is_compound' => ['boolean'],
            'applies_to_shipping' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);
    }
}
