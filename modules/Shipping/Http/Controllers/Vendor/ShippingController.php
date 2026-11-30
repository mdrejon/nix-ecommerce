<?php

namespace Modules\Shipping\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Shipping\Enums\FreeShippingRequirement;
use Modules\Shipping\Enums\ShippingCostType;
use Modules\Shipping\Enums\ShippingMethodType;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\Models\ShippingZone;

class ShippingController extends Controller
{
    public function index(Request $request, SettingsRepository $settings): Response
    {
        abort_unless((bool) $settings->get('shipping.vendor_methods', false), 403);
        $vendor = $request->user()?->currentVendor();
        abort_unless($vendor !== null, 403);

        $zones = ShippingZone::query()->active()->orderBy('sort_order')->get(['id', 'name']);
        $methods = ShippingMethod::query()
            ->where('vendor_id', $vendor->id)
            ->with('zone:id,name')
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Shipping::Vendor/Shipping/Index', [
            'zones' => $zones,
            'methods' => $methods,
            'options' => [
                'method_types' => ShippingMethodType::options(),
                'cost_types' => ShippingCostType::options(),
                'free_requirements' => FreeShippingRequirement::options(),
            ],
        ]);
    }

    public function store(Request $request, SettingsRepository $settings): RedirectResponse
    {
        abort_unless((bool) $settings->get('shipping.vendor_methods', false), 403);
        $vendor = $request->user()?->currentVendor();
        abort_unless($vendor !== null, 403);

        $data = $request->validate([
            'zone_id' => ['required', 'integer', 'exists:shipping_zones,id'],
            'type' => ['required', Rule::enum(ShippingMethodType::class)],
            'name' => ['required', 'string', 'max:100'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'cost_type' => ['required', Rule::enum(ShippingCostType::class)],
            'is_taxable' => ['boolean'],
            'free_requirement' => ['nullable', Rule::enum(FreeShippingRequirement::class)],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'class_costs' => ['nullable', 'array'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $data['vendor_id'] = $vendor->id;

        ShippingMethod::query()->create($data);

        return back()->with('success', __('Vendor shipping method created.'));
    }

    public function destroy(Request $request, ShippingMethod $method, SettingsRepository $settings): RedirectResponse
    {
        abort_unless((bool) $settings->get('shipping.vendor_methods', false), 403);
        $vendor = $request->user()?->currentVendor();
        abort_unless($vendor !== null && (int) $method->vendor_id === (int) $vendor->id, 403);

        $method->delete();

        return back()->with('success', __('Vendor shipping method deleted.'));
    }
}
