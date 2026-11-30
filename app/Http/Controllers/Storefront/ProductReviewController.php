<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Reviews\ReviewResource;
use App\Models\Product;
use App\Models\Review;
use App\Services\Reviews\ProductRatingAggregator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function __invoke(Request $request, string $slug, ProductRatingAggregator $aggregator): JsonResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $query = Review::query()
            ->where('product_id', $product->id)
            ->approved()
            ->with(['user:id,name', 'media'])
            ->orderByDesc('id');

        if ($rating = $request->query('rating')) {
            $query->where('rating', (int) $rating);
        }

        $reviews = $query->paginate(max(1, min(30, (int) $request->query('per_page', 10))));

        return response()->json([
            'summary' => $aggregator->productSummary($product),
            'reviews' => ReviewResource::collection($reviews)->response()->getData(true),
        ]);
    }
}
