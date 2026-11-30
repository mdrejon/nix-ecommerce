<?php

namespace Modules\Refund\Http\Controllers\Admin;

use App\Enums\RefundMethod;
use App\Enums\RefundStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Refund\Http\Resources\RefundResource;
use Modules\Refund\Models\Refund;
use Modules\Refund\Models\RefundReason;
use Modules\Refund\Services\RefundService;

class RefundController extends Controller
{
    public function __construct(protected RefundService $refunds) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        $list = Refund::query()
            ->with(['order', 'orderItem', 'user', 'vendor', 'reason'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = '%'.$request->string('search')->toString().'%';
                $query->where('number', 'like', $term);
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = Refund::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return Inertia::render('Refund::Admin/Refunds/Index', [
            'refunds' => RefundResource::collection($list),
            'status_counts' => $counts,
            'statuses' => RefundStatus::options(),
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function edit(Request $request, Refund $refund): Response
    {
        abort_unless($request->user()?->can('orders.edit'), 403);

        $refund->load(['order', 'orderItem', 'user', 'vendor', 'reason', 'messages.user']);

        return Inertia::render('Refund::Admin/Refunds/Edit', [
            'refund' => RefundResource::make($refund)->resolve($request),
            'statuses' => RefundStatus::options(),
            'methods' => RefundMethod::options(),
            'reasons' => RefundReason::query()->active()->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Refund $refund): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->can('orders.edit'), 403);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', array_column(RefundStatus::cases(), 'value'))],
            'refund_method' => ['nullable', 'string', 'in:'.implode(',', array_column(RefundMethod::cases(), 'value'))],
            'restock' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->refunds->process(
            refund: $refund,
            targetStatus: RefundStatus::from($validated['status']),
            method: isset($validated['refund_method']) ? RefundMethod::from($validated['refund_method']) : RefundMethod::Wallet,
            restock: (bool) ($validated['restock'] ?? false),
            actor: $user,
            note: $validated['note'] ?? null,
        );

        return back()->with('success', __('Refund updated successfully.'));
    }

    public function reply(Request $request, Refund $refund): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $user->can('orders.edit'), 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $this->refunds->addMessage($refund, $user, $validated['message']);

        return back()->with('success', __('Reply sent.'));
    }
}
