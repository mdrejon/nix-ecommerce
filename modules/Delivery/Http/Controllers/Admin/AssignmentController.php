<?php

namespace Modules\Delivery\Http\Controllers\Admin;

use App\Enums\DeliveryAssignmentStatus;
use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Delivery\Http\Resources\DeliveryAssignmentResource;
use Modules\Delivery\Models\DeliveryAssignment;
use Modules\Delivery\Models\DeliveryMan;
use Modules\Delivery\Services\DeliveryService;

class AssignmentController extends Controller
{
    public function __construct(protected DeliveryService $delivery) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('delivery.view')), 403);

        $query = DeliveryAssignment::query()
            ->with(['subOrder.order', 'deliveryMan.user']);

        $paginator = TableQuery::for($query, $request)
            ->search(['subOrder.number', 'deliveryMan.user.name'])
            ->sortable(['id', 'status', 'cod_amount', 'assigned_at', 'delivered_at'], 'id', 'desc')
            ->filters(['status', 'delivery_man_id'])
            ->paginate();

        return Inertia::render('Delivery::Admin/Assignments/Index', [
            'items' => DeliveryAssignmentResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'statuses' => DeliveryAssignmentStatus::options(),
                'delivery_men' => $this->delivery->availableDeliveryMen(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('delivery.manage') || $user->can('orders.edit')), 403);

        $validated = $request->validate([
            'sub_order_id' => ['required', 'integer', 'exists:sub_orders,id'],
            'delivery_man_id' => ['required', 'integer', 'exists:delivery_men,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $subOrder = SubOrder::query()->findOrFail((int) $validated['sub_order_id']);
        $deliveryMan = DeliveryMan::query()->findOrFail((int) $validated['delivery_man_id']);

        $this->delivery->assign($subOrder, $deliveryMan, $user, $validated['note'] ?? null);

        return back()->with('success', __('Delivery man assigned to sub-order.'));
    }

    public function updateStatus(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('delivery.manage')), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(DeliveryAssignmentStatus::class)],
            'collected_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->delivery->updateStatus(
            $assignment,
            DeliveryAssignmentStatus::from((string) $validated['status']),
            $user,
            isset($validated['collected_amount']) ? (float) $validated['collected_amount'] : null,
            $validated['note'] ?? null,
        );

        return back()->with('success', __('Delivery assignment status updated.'));
    }
}
