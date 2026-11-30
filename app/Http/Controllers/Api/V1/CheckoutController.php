<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\PlaceOrderRequest;
use App\Http\Resources\Orders\OrderDetailResource;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentManager;
use App\Services\Sales\CheckoutService;
use App\Services\Storefront\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    /** @var list<string> */
    protected const SUPPORTED_API_GATEWAYS = [
        'cod',
        'bank_transfer',
    ];

    public function __construct(
        protected CartService $cartService,
        protected CheckoutService $checkoutService,
        protected PaymentManager $paymentManager,
    ) {}

    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $method = trim((string) ($payload['payment_method'] ?? 'cod'));

        if (! in_array($method, self::SUPPORTED_API_GATEWAYS, true)) {
            throw ValidationException::withMessages([
                'payment_method' => [__('API checkout currently supports Cash on Delivery (cod) or Bank Transfer (bank_transfer) only.')],
            ]);
        }

        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey !== '') {
            $existing = Order::query()
                ->where('idempotency_key', $idempotencyKey)
                ->where('user_id', $request->user()->id)
                ->first();

            if ($existing !== null) {
                $existing->load(['status', 'subOrders.status', 'subOrders.items', 'subOrders.vendor', 'addresses', 'payments']);

                return response()->json([
                    'data' => (new OrderDetailResource($existing))->resolve($request),
                ], 200);
            }
        }

        $cart = $this->cartService->current($request);
        if ($cart === null || $cart->items()->count() === 0) {
            throw ValidationException::withMessages([
                'cart' => [__('Your shopping cart is empty.')],
            ]);
        }

        $payload['payment_method'] = $method;
        $payload['ip'] = $request->ip();
        $payload['user_agent'] = $request->userAgent();

        $order = $this->checkoutService->place($payload, $cart, $request->user());

        if (
            $this->paymentManager->has($method)
            && Schema::hasTable('payment_gateways')
            && PaymentGateway::query()->where('code', $method)->where('is_active', true)->exists()
        ) {
            $this->paymentManager->initiate($order, $method);
        }

        $order->load(['status', 'subOrders.status', 'subOrders.items', 'subOrders.vendor', 'addresses', 'payments']);

        return response()->json([
            'message' => __('Order placed successfully.'),
            'data' => (new OrderDetailResource($order))->resolve($request),
        ], 201);
    }
}
