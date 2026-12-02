<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductCardResource;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WishlistController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $products = Product::query()
            ->published()
            ->whereIn('products.id', Wishlist::query()->where('user_id', $user->id)->select('product_id'))
            ->with([
                'thumbnail:id,disk,directory,filename,conversions',
                'media:id,disk,directory,filename,conversions',
                'vendor:id,name,slug',
            ])
            ->latest('products.id')
            ->paginate(24);

        return Inertia::render('Storefront/Account/Wishlist', [
            'items' => ProductCardResource::collection($products),
        ]);
    }

    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $existing = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $wishlisted = false;
            $message = __('Removed from wishlist.');
        } else {
            abort_unless(Product::query()->published()->where('id', $product->id)->exists(), 404);

            Wishlist::query()->create([
                'user_id' => $user->id,
                'product_id' => $product->id,
            ]);
            $wishlisted = true;
            $message = __('Added to wishlist.');
        }

        $count = Wishlist::query()->where('user_id', $user->id)->count();

        if ($request->expectsJson()) {
            return response()->json([
                'wishlisted' => $wishlisted,
                'count' => $count,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
