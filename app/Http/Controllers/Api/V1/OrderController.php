<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Orders\OrderDetailResource;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['status', 'subOrders.status', 'subOrders.items'])
            ->orderByDesc('id')
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, string $number): OrderDetailResource
    {
        $order = Order::query()
            ->where('number', $number)
            ->with([
                'status',
                'addresses',
                'payments',
                'subOrders.status',
                'subOrders.items',
                'subOrders.vendor:id,name,slug',
                'subOrders.shipments',
                'statusHistories.toStatus',
            ])
            ->firstOrFail();

        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        return new OrderDetailResource($order);
    }
}
