<?php

namespace Modules\Shipping\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;
use Modules\Shipping\Enums\FreeShippingRequirement;
use Modules\Shipping\Enums\ShippingCostType;
use Modules\Shipping\Enums\ShippingMethodType;
use Modules\Shipping\Models\ShippingClass;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\Models\ShippingZone;
use Modules\Shipping\Models\ShippingZoneLocation;

class ShippingController extends Controller
{
    public function index(Request $request, SettingsRepository $settings): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $zones = ShippingZone::query()
            ->with(['locations.country:id,name', 'locations.state:id,name', 'locations.city:id,name', 'methods' => fn ($q) => $q->whereNull('vendor_id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $classes = ShippingClass::query()->orderBy('name')->get();

        return Inertia::render('Shipping::Admin/Shipping/Index', [
            'zones' => $zones,
            'classes' => $classes,
            'settings' => [
                'calculator_on_cart' => (bool) $settings->get('shipping.calculator_on_cart', true),
                'hide_cost_until_address' => (bool) $settings->get('shipping.hide_cost_until_address', false),
                'destination' => (string) $settings->get('shipping.destination', 'shipping'),
                'vendor_methods' => (bool) $settings->get('shipping.vendor_methods', false),
                'vendor_assign_provider' => (bool) $settings->get('shipping.vendor_assign_provider', false),
                'item_wise_tracking' => (bool) $settings->get('shipping.item_wise_tracking', false),
            ],
            'options' => $this->options(),
        ]);
    }

    public function createZone(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('Shipping::Admin/Shipping/ZoneForm', [
            'zone' => null,
            'countries' => Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'options' => $this->options(),
        ]);
    }

    public function editZone(Request $request, ShippingZone $zone): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $zone->load(['locations', 'methods' => fn ($q) => $q->whereNull('vendor_id')]);

        return Inertia::render('Shipping::Admin/Shipping/ZoneForm', [
            'zone' => $zone,
            'countries' => Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'options' => $this->options(),
        ]);
    }

    public function storeZone(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $data = $this->validateZone($request);

        DB::transaction(function () use ($data): void {
            $zone = ShippingZone::query()->create([
                'name' => $data['name'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->syncLocations($zone, $data['locations']);
        });

        return redirect()->route('admin.shipping.index')->with('success', __('Shipping zone created.'));
    }

    public function updateZone(Request $request, ShippingZone $zone): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $data = $this->validateZone($request);

        DB::transaction(function () use ($zone, $data): void {
            $zone->update([
                'name' => $data['name'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->syncLocations($zone, $data['locations']);
        });

        return back()->with('success', __('Shipping zone updated.'));
    }

    public function destroyZone(Request $request, ShippingZone $zone): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $zone->delete();

        return back()->with('success', __('Shipping zone deleted.'));
    }

    public function storeMethod(Request $request, ShippingZone $zone): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $data = $this->validateMethod($request);
        $data['zone_id'] = $zone->id;
        $data['vendor_id'] = null;

        ShippingMethod::query()->create($data);

        return back()->with('success', __('Shipping method added.'));
    }

    public function updateMethod(Request $request, ShippingMethod $method): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $method->update($this->validateMethod($request));

        return back()->with('success', __('Shipping method updated.'));
    }

    public function destroyMethod(Request $request, ShippingMethod $method): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $method->delete();

        return back()->with('success', __('Shipping method deleted.'));
    }

    public function storeClass(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:shipping_classes,slug'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        ShippingClass::query()->create($validated);

        return back()->with('success', __('Shipping class created.'));
    }

    public function updateClass(Request $request, ShippingClass $shippingClass): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('shipping_classes', 'slug')->ignore($shippingClass->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $shippingClass->update($validated);

        return back()->with('success', __('Shipping class updated.'));
    }

    public function destroyClass(Request $request, ShippingClass $shippingClass): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $shippingClass->delete();

        return back()->with('success', __('Shipping class deleted.'));
    }

    public function updateSettings(Request $request, SettingsRepository $settings): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'calculator_on_cart' => ['boolean'],
            'hide_cost_until_address' => ['boolean'],
            'destination' => ['required', Rule::in(['shipping', 'billing', 'force_shipping'])],
            'vendor_methods' => ['boolean'],
            'vendor_assign_provider' => ['boolean'],
            'item_wise_tracking' => ['boolean'],
        ]);

        foreach ($validated as $key => $value) {
            $settings->set("shipping.{$key}", $value);
        }

        return back()->with('success', __('Shipping settings updated.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateZone(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
            'locations' => ['required', 'array', 'min:1'],
            'locations.*.country_id' => ['required', 'integer', 'exists:countries,id'],
            'locations.*.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'locations.*.city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'locations.*.zip_pattern' => ['nullable', 'string', 'max:50'],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $locations
     */
    protected function syncLocations(ShippingZone $zone, array $locations): void
    {
        $zone->locations()->delete();

        foreach ($locations as $loc) {
            ShippingZoneLocation::query()->create([
                'zone_id' => $zone->id,
                'country_id' => (int) $loc['country_id'],
                'state_id' => isset($loc['state_id']) ? (int) $loc['state_id'] : null,
                'city_id' => isset($loc['city_id']) ? (int) $loc['city_id'] : null,
                'zip_pattern' => $loc['zip_pattern'] ?? null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateMethod(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::enum(ShippingMethodType::class)],
            'name' => ['required', 'string', 'max:100'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'cost_type' => ['required', Rule::enum(ShippingCostType::class)],
            'is_taxable' => ['boolean'],
            'free_requirement' => ['nullable', Rule::enum(FreeShippingRequirement::class)],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'class_costs' => ['nullable', 'array'],
            'class_costs.*' => ['numeric', 'min:0'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function options(): array
    {
        return [
            'method_types' => ShippingMethodType::options(),
            'cost_types' => ShippingCostType::options(),
            'free_requirements' => FreeShippingRequirement::options(),
        ];
    }
}
