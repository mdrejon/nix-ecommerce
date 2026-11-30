<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Marketing\CouponService;
use App\Services\Storefront\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartCouponController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected CouponService $couponService,
    ) {}

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $cart = $this->cartService->current($request);
        if ($cart === null) {
            return $this->errorResponse($request, __('Your cart is empty.'));
        }

        $summary = $this->cartService->summary($cart, $request);
        if ($summary['count'] === 0) {
            return $this->errorResponse($request, __('Your cart is empty.'));
        }

        $this->couponService->apply((string) $validated['code'], $cart, $summary, $request->user());

        $updated = $this->cartService->summary($cart, $request);
        $message = __('Coupon applied successfully.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart' => $updated,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, string $code): JsonResponse|RedirectResponse
    {
        $cart = $this->cartService->current($request);
        if ($cart !== null) {
            $this->couponService->remove($cart, $code);
        }

        $updated = $this->cartService->summary($cart, $request);
        $message = __('Coupon removed.');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart' => $updated,
            ]);
        }

        return back()->with('success', $message);
    }

    protected function errorResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }
}
