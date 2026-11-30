<?php

namespace Modules\Refund\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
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
        $user = $request->user();
        abort_if($user === null, 403);

        $list = Refund::query()
            ->with(['order', 'orderItem', 'reason'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Refund::Account/Refunds/Index', [
            'refunds' => RefundResource::collection($list),
            'reasons' => RefundReason::query()->active()->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'order_item_id' => ['required', 'integer', 'exists:order_items,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'refund_reason_id' => ['nullable', 'integer', 'exists:refund_reasons,id'],
            'details' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'max:4096'],
        ]);

        $item = OrderItem::query()->findOrFail($validated['order_item_id']);

        $refund = $this->refunds->requestRefund(
            customer: $user,
            item: $item,
            qty: (int) $validated['qty'],
            reasonId: isset($validated['refund_reason_id']) ? (int) $validated['refund_reason_id'] : null,
            details: $validated['details'] ?? null,
            attachments: $request->file('images', []),
        );

        return redirect()->route('account.refunds.show', $refund->number)
            ->with('success', __('Refund request :number submitted.', ['number' => $refund->number]));
    }

    public function show(Request $request, Refund $refund): Response
    {
        $user = $request->user();
        abort_unless($user !== null && (int) $refund->user_id === (int) $user->id, 403);

        $refund->load(['order', 'orderItem', 'vendor', 'reason', 'messages.user']);

        return Inertia::render('Refund::Account/Refunds/Show', [
            'refund' => RefundResource::make($refund)->resolve($request),
        ]);
    }

    public function reply(Request $request, Refund $refund): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && (int) $refund->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'max:4096'],
        ]);

        $this->refunds->addMessage($refund, $user, $validated['message'], $request->file('images', []));

        return back()->with('success', __('Reply sent.'));
    }
}
