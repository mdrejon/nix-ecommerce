<?php

namespace Modules\Delivery\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Delivery\Models\DeliveryMan;
use Modules\Delivery\Services\DeliveryService;

class AssignmentController extends Controller
{
    public function __construct(protected DeliveryService $delivery) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless($user !== null && $vendor !== null && $user->can('vendor.orders.edit'), 403);
        abort_unless((bool) setting('delivery.vendor_can_assign', false), 403);

        $validated = $request->validate([
            'sub_order_id' => ['required', 'integer', 'exists:sub_orders,id'],
            'delivery_man_id' => ['required', 'integer', 'exists:delivery_men,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $subOrder = SubOrder::query()
            ->where('vendor_id', $vendor->id)
            ->findOrFail((int) $validated['sub_order_id']);

        $deliveryMan = DeliveryMan::query()->findOrFail((int) $validated['delivery_man_id']);

        $this->delivery->assign($subOrder, $deliveryMan, $user, $validated['note'] ?? null);

        return back()->with('success', __('Delivery man assigned.'));
    }
}
