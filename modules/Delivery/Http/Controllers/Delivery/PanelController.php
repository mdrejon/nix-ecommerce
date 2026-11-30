<?php

namespace Modules\Delivery\Http\Controllers\Delivery;

use App\Enums\DeliveryAssignmentStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Delivery\Http\Resources\DeliveryAssignmentResource;
use Modules\Delivery\Models\DeliveryAssignment;
use Modules\Delivery\Models\DeliveryMan;
use Modules\Delivery\Services\DeliveryService;

class PanelController extends Controller
{
    public function __construct(protected DeliveryService $delivery) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $deliveryMan = DeliveryMan::query()->where('user_id', $user?->id)->first();
        abort_if($user === null || $deliveryMan === null, 403);

        $assignments = DeliveryAssignment::query()
            ->with(['subOrder.order'])
            ->where('delivery_man_id', $deliveryMan->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Delivery::Delivery/Index', [
            'assignments' => DeliveryAssignmentResource::collection($assignments),
            'summary' => [
                'total_cod_collected' => round((float) DeliveryAssignment::query()->where('delivery_man_id', $deliveryMan->id)->sum('collected_amount'), 2),
                'total_commission' => round((float) DeliveryAssignment::query()->where('delivery_man_id', $deliveryMan->id)->where('status', DeliveryAssignmentStatus::Delivered->value)->sum('commission'), 2),
            ],
            'options' => [
                'statuses' => DeliveryAssignmentStatus::options(),
            ],
        ]);
    }

    public function updateStatus(Request $request, DeliveryAssignment $assignment): RedirectResponse
    {
        $user = $request->user();
        $deliveryMan = DeliveryMan::query()->where('user_id', $user?->id)->first();
        abort_unless($user !== null && $deliveryMan !== null && (int) $assignment->delivery_man_id === (int) $deliveryMan->id, 403);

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

        return back()->with('success', __('Delivery status updated.'));
    }
}
