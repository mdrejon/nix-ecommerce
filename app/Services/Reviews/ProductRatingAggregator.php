<?php

namespace App\Services\Reviews;

use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\Vendor;

class ProductRatingAggregator
{
    public function recalculateForReview(Review $review): void
    {
        $this->recalculateForProduct((int) $review->product_id);

        if ($review->vendor_id !== null) {
            $this->recalculateForVendor((int) $review->vendor_id);
        }
    }

    public function recalculateForProduct(int $productId): void
    {
        $stats = Review::query()
            ->where('product_id', $productId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        Product::query()->where('id', $productId)->update([
            'rating_count' => (int) ($stats?->cnt ?? 0),
            'rating_avg' => round((float) ($stats?->avg_rating ?? 0), 2),
        ]);
    }

    public function recalculateForVendor(int $vendorId): void
    {
        $stats = Review::query()
            ->where('vendor_id', $vendorId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        Vendor::query()->where('id', $vendorId)->update([
            'rating_count' => (int) ($stats?->cnt ?? 0),
            'rating_avg' => round((float) ($stats?->avg_rating ?? 0), 2),
        ]);
    }

    /**
     * @return array{avg: float, count: int, breakdown: array<int, int>}
     */
    public function productSummary(Product $product): array
    {
        $counts = Review::query()
            ->where('product_id', $product->id)
            ->approved()
            ->selectRaw('rating, COUNT(*) as cnt')
            ->groupBy('rating')
            ->pluck('cnt', 'rating')
            ->all();

        $breakdown = [];
        foreach ([5, 4, 3, 2, 1] as $star) {
            $breakdown[$star] = (int) ($counts[$star] ?? 0);
        }

        return [
            'avg' => (float) $product->rating_avg,
            'count' => (int) $product->rating_count,
            'breakdown' => $breakdown,
        ];
    }
}
