<?php

namespace Modules\Inventory\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Inventory\Http\Requests\UpdateInventorySettingsRequest;
use Modules\Inventory\Models\InventoryLocation;

class InventorySettingsController extends Controller
{
    public function __construct(protected SettingsRepository $settings) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('inventory.settings.manage')), 403);

        $inHouseLocations = InventoryLocation::query()
            ->whereNull('vendor_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'is_default']);

        return Inertia::render('Inventory::Admin/Settings', [
            'settings' => [
                'reduce_stock_on' => (string) $this->settings->get('inventory.reduce_stock_on', 'placed'),
                'allow_negative' => (bool) $this->settings->get('inventory.allow_negative', false),
                'default_location_id' => $this->settings->get('inventory.default_location_id'),
                'order_fulfill' => (string) $this->settings->get('inventory.order_fulfill', 'default'),
                'stock_threshold' => (int) $this->settings->get('product.stock_threshold', 5),
                'notify_low_stock' => (bool) $this->settings->get('product.notify_low_stock', true),
                'notify_out_of_stock' => (bool) $this->settings->get('product.notify_out_of_stock', true),
            ],
            'options' => [
                'locations' => $inHouseLocations,
            ],
        ]);
    }

    public function update(UpdateInventorySettingsRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('inventory.settings.manage')), 403);

        $data = $request->validated();

        $this->settings->set('inventory.reduce_stock_on', $data['reduce_stock_on']);
        $this->settings->set('inventory.allow_negative', (bool) $data['allow_negative']);
        $this->settings->set('inventory.default_location_id', $data['default_location_id']);
        $this->settings->set('inventory.order_fulfill', $data['order_fulfill']);
        $this->settings->set('product.stock_threshold', (int) $data['stock_threshold']);
        $this->settings->set('product.notify_low_stock', (bool) $data['notify_low_stock']);
        $this->settings->set('product.notify_out_of_stock', (bool) $data['notify_out_of_stock']);

        return back()->with('success', __('Inventory settings updated.'));
    }
}
