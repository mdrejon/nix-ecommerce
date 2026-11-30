<?php

namespace Modules\Refund\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Refund\Http\Resources\RefundResource;
use Modules\Refund\Models\Refund;
use Modules\Refund\Services\RefundService;

class RefundController extends Controller
{
    public function __construct(protected RefundService $refunds) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless($user !== null && $vendor !== null && $user->can('vendor.orders.view'), 403);

        $list = Refund::query()
            ->with(['order', 'orderItem', 'user', 'reason'])
            ->where('vendor_id', $vendor->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Refund::Vendor/Refunds/Index', [
            'refunds' => RefundResource::collection($list),
            'filters' => $request->only(['status']),
        ]);
    }

    public function show(Request $request, Refund $refund): Response
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless(
            $user !== null && $vendor !== null && $user->can('vendor.orders.view') && (int) $refund->vendor_id === (int) $vendor->id,
            403
        );

        $refund->load(['order', 'orderItem', 'user', 'reason', 'messages.user']);

        return Inertia::render('Refund::Vendor/Refunds/Show', [
            'refund' => RefundResource::make($refund)->resolve($request),
        ]);
    }

    public function respond(Request $request, Refund $refund): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless(
            $user !== null && $vendor !== null && $user->can('vendor.orders.edit') && (int) $refund->vendor_id === (int) $vendor->id,
            403
        );

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:accept,decline'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->refunds->vendorRespond($refund, (int) $vendor->id, $user, $validated['decision'], $validated['note'] ?? null);

        return back()->with('success', __('Refund decision recorded.'));
    }

    public function reply(Request $request, Refund $refund): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->currentVendor();
        abort_unless(
            $user !== null && $vendor !== null && $user->can('vendor.orders.edit') && (int) $refund->vendor_id === (int) $vendor->id,
            403
        );

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $this->refunds->addMessage($refund, $user, $validated['message']);

        return back()->with('success', __('Reply sent.'));
    }
}
