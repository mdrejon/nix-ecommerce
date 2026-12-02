<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\ProductPageResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompareController extends Controller
{
    public const SESSION_KEY = 'compare_ids';

    public const MAX_ITEMS = 4;

    public function index(Request $request): Response
    {
        $ids = array_slice((array) $request->session()->get(self::SESSION_KEY, []), 0, self::MAX_ITEMS);

        $products = $ids === []
            ? collect()
            : Product::query()
                ->published()
                ->whereIn('id', $ids)
                ->with([
                    'thumbnail:id,disk,directory,filename,conversions',
                    'brand:id,name,slug',
                    'vendor:id,name,slug',
                    'productAttributes.attribute',
                    'attributeValues',
                ])
                ->get();

        return Inertia::render('Storefront/Compare', [
            'products' => ProductPageResource::collection($products)->resolve($request),
        ]);
    }

    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $ids = array_values(array_map('intval', (array) $request->session()->get(self::SESSION_KEY, [])));
        $productId = (int) $product->id;

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== $productId));
            $added = false;
            $message = __('Removed from compare list.');
        } else {
            abort_unless(Product::query()->published()->where('id', $productId)->exists(), 404);

            if (count($ids) >= self::MAX_ITEMS) {
                $error = __('You can compare up to :max products at a time.', ['max' => self::MAX_ITEMS]);

                if ($request->expectsJson()) {
                    return response()->json(['message' => $error, 'ids' => $ids], 422);
                }

                return back()->with('error', $error);
            }

            $ids[] = $productId;
            $added = true;
            $message = __('Added to compare list.');
        }

        $request->session()->put(self::SESSION_KEY, $ids);

        if ($request->expectsJson()) {
            return response()->json([
                'added' => $added,
                'ids' => $ids,
                'count' => count($ids),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);
        $message = __('Compare list cleared.');

        if ($request->expectsJson()) {
            return response()->json([
                'ids' => [],
                'count' => 0,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
