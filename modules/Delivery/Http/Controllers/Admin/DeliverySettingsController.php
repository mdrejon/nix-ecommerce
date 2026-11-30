<?php

namespace Modules\Delivery\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliverySettingsController extends Controller
{
    public function __construct(protected SettingsRepository $settings) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('delivery.settings.manage')), 403);

        return Inertia::render('Delivery::Admin/Settings', [
            'settings' => [
                'commission_flat' => (float) $this->settings->get('delivery.commission_flat', 0),
                'commission_percentage' => (float) $this->settings->get('delivery.commission_percentage', 0),
                'payment_type' => (string) $this->settings->get('delivery.payment_type', 'per_delivery'),
                'vendor_can_assign' => (bool) $this->settings->get('delivery.vendor_can_assign', false),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('delivery.settings.manage')), 403);

        $validated = $request->validate([
            'commission_flat' => ['required', 'numeric', 'min:0'],
            'commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'payment_type' => ['required', 'string', 'in:per_delivery,salary'],
            'vendor_can_assign' => ['required', 'boolean'],
        ]);

        $this->settings->set('delivery.commission_flat', (float) $validated['commission_flat']);
        $this->settings->set('delivery.commission_percentage', (float) $validated['commission_percentage']);
        $this->settings->set('delivery.payment_type', $validated['payment_type']);
        $this->settings->set('delivery.vendor_can_assign', (bool) $validated['vendor_can_assign']);

        return back()->with('success', __('Delivery settings updated.'));
    }
}
