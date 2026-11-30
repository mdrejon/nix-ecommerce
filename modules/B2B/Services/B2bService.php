<?php

namespace Modules\B2B\Services;

use App\Enums\QuoteStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\B2B\Models\ProductPriceTier;
use Modules\B2B\Models\QuoteRequest;

class B2bService
{
    /**
     * Replace price tiers for a product atomically.
     *
     * @param  array<int, array<string, mixed>>  $tiers
     */
    public function syncTiers(Product $product, array $tiers): void
    {
        DB::transaction(function () use ($product, $tiers): void {
            ProductPriceTier::query()->where('product_id', $product->id)->delete();

            foreach ($tiers as $tier) {
                ProductPriceTier::query()->create([
                    'product_id' => $product->id,
                    'variation_id' => ! empty($tier['variation_id']) ? (int) $tier['variation_id'] : null,
                    'min_qty' => max(1, (int) $tier['min_qty']),
                    'price' => round((float) $tier['price'], 2),
                    'customer_group' => ! empty($tier['customer_group']) ? (string) $tier['customer_group'] : null,
                ]);
            }
        });
    }

    public function createQuote(User $user, Product $product, int $qty, ?string $message = null): QuoteRequest
    {
        return QuoteRequest::query()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'qty' => max(1, $qty),
            'message' => $message,
            'status' => QuoteStatus::Pending,
        ])->fresh(['user', 'product']);
    }

    public function updateQuoteStatus(QuoteRequest $quote, QuoteStatus $status): QuoteRequest
    {
        $quote->forceFill(['status' => $status])->save();

        return $quote->fresh(['user', 'product']);
    }
}
