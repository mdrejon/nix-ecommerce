<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Storefront\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cartService->current($request);

        return response()->json([
            'data' => $this->cartService->summary($cart, $request),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variation_id' => ['nullable', 'integer', 'exists:product_variations,id'],
            'qty' => ['required', 'integer', 'min:1'],
            'options' => ['nullable', 'array'],
        ]);

        $product = Product::query()->findOrFail((int) $validated['product_id']);
        $variation = ! empty($validated['variation_id'])
            ? ProductVariation::query()->findOrFail((int) $validated['variation_id'])
            : null;

        $cart = $this->cartService->current($request, createIfMissing: true);

        $item = $this->cartService->add(
            product: $product,
            variation: $variation,
            qty: (int) $validated['qty'],
            options: (array) ($validated['options'] ?? []),
            cart: $cart,
        );

        return response()->json([
            'message' => __('Item added to cart.'),
            'item_id' => $item->id,
            'data' => $this->cartService->summary($cart->fresh(), $request),
        ], 201);
    }

    public function update(Request $request, int $item): JsonResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $cart = $this->cartService->current($request);
        $cartItem = CartItem::query()->where('id', $item)->firstOrFail();

        abort_unless($cart !== null && (int) $cartItem->cart_id === (int) $cart->id, 403);

        $this->cartService->update($cartItem, (int) $validated['qty']);

        return response()->json([
            'data' => $this->cartService->summary($cart->fresh(), $request),
        ]);
    }

    public function destroy(Request $request, int $item): JsonResponse
    {
        $cart = $this->cartService->current($request);
        $cartItem = CartItem::query()->where('id', $item)->firstOrFail();

        abort_unless($cart !== null && (int) $cartItem->cart_id === (int) $cart->id, 403);

        $this->cartService->remove($cartItem);

        return response()->json([
            'data' => $this->cartService->summary($cart->fresh(), $request),
        ]);
    }
}
