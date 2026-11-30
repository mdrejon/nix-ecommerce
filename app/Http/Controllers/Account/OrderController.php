<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatusType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Orders\OrderDetailResource;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\Sales\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders) {}

    public function index(Request $request): Response
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['status', 'subOrders.status', 'subOrders.items'])
            ->orderByDesc('id')
            ->paginate(15);

        return Inertia::render('Storefront/Account/Orders/Index', [
            'orders' => OrderResource::collection($orders),
        ]);
    }

    public function show(Request $request, string $number): Response
    {
        $order = $this->resolveOwnedOrder($request, $number);

        return Inertia::render('Storefront/Account/Orders/Show', [
            'order' => (new OrderDetailResource($order))->resolve($request),
        ]);
    }

    public function cancel(Request $request, string $number): RedirectResponse
    {
        $order = $this->resolveOwnedOrder($request, $number);

        $cancelledStatus = OrderStatus::query()
            ->where('type', OrderStatusType::Cancelled)
            ->orderBy('sort_order')
            ->firstOrFail();

        $subOrderId = $request->input('sub_order_id');
        $targets = $subOrderId
            ? $order->subOrders->where('id', (int) $subOrderId)
            : $order->subOrders;

        $eligible = $targets->filter(fn ($sub): bool => (bool) $sub->status?->customer_can_cancel);
        abort_if($eligible->isEmpty(), 422, __('This order can no longer be cancelled.'));

        $note = trim((string) $request->input('note', '')) ?: __('Cancelled by customer.');

        foreach ($eligible as $sub) {
            $this->orders->changeSubOrderStatus($sub, $cancelledStatus, $request->user(), $note, false);
        }

        return back()->with('success', __('Order cancelled successfully.'));
    }

    public function invoice(Request $request, string $number): HttpResponse
    {
        $order = $this->resolveOwnedOrder($request, $number);

        return $this->orders->invoiceResponse($order);
    }

    protected function resolveOwnedOrder(Request $request, string $number): Order
    {
        $order = Order::query()
            ->where('number', $number)
            ->with([
                'status',
                'addresses',
                'subOrders.vendor:id,name,slug',
                'subOrders.status',
                'subOrders.items',
                'subOrders.shipments.items',
                'statusHistories.fromStatus',
                'statusHistories.toStatus',
                'statusHistories.user:id,name',
                'notes' => fn ($q) => $q->where('is_customer_visible', true),
                'payments',
            ])
            ->firstOrFail();

        abort_unless($order->user_id !== null && (int) $order->user_id === (int) $request->user()->id, 403);

        return $order;
    }
}
