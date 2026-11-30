<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Storefront\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Storefront/Cart', [
            'cart' => $this->cartService->summary(request: $request),
        ]);
    }

    public function drawer(Request $request): JsonResponse
    {
        return response()->json($this->cartService->summary(request: $request));
    }

    public function store(CartItemRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $product = Product::query()->with('vendor')->findOrFail((int) $validated['product_id']);
        $variation = ! empty($validated['variation_id'])
            ? ProductVariation::query()->find((int) $validated['variation_id'])
            : null;

        $this->cartService->add(
            product: $product,
            variation: $variation,
            qty: (int) ($validated['qty'] ?? 1),
            options: is_array($validated['options'] ?? null) ? $validated['options'] : [],
        );

        $summary = $this->cartService->summary(request: $request);
        $message = __('Added to cart.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart' => $summary,
            ]);
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeItemOwnership($request, $item);

        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        $this->cartService->update($item, (int) $validated['qty']);

        $summary = $this->cartService->summary(request: $request);
        $message = __('Cart updated.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart' => $summary,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->authorizeItemOwnership($request, $item);

        $this->cartService->remove($item);

        $summary = $this->cartService->summary(request: $request);
        $message = __('Item removed from cart.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart' => $summary,
            ]);
        }

        return back()->with('success', $message);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $cart = $this->cartService->current($request);
        $this->cartService->clear($cart);

        $summary = $this->cartService->summary($cart, $request);
        $message = __('Cart cleared.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart' => $summary,
            ]);
        }

        return back()->with('success', $message);
    }

    protected function authorizeItemOwnership(Request $request, CartItem $item): void
    {
        $currentCart = $this->cartService->current($request);
        abort_unless($currentCart !== null && (int) $item->cart_id === (int) $currentCart->id, 403);
    }
}
