<?php

namespace Modules\B2B\Services;

use App\Contracts\PriceResolver;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use Modules\B2B\Models\ProductPriceTier;

class B2bPriceResolver implements PriceResolver
{
    public function resolveUnitPrice(Product $product, ?ProductVariation $variation, int $qty, ?User $user = null): float
    {
        $basePrice = $variation !== null
            ? (float) $variation->effective_price
            : (float) $product->effective_price;

        $isB2bCustomer = $user !== null && $user->hasRole('b2b-customer');
        $allowedGroups = $isB2bCustomer ? ['b2b'] : [];

        $tiers = ProductPriceTier::query()
            ->where('product_id', $product->id)
            ->where('min_qty', '<=', max(1, $qty))
            ->where(function ($q) use ($variation): void {
                if ($variation !== null) {
                    $q->where('variation_id', $variation->id)->orWhereNull('variation_id');
                } else {
                    $q->whereNull('variation_id');
                }
            })
            ->where(function ($q) use ($allowedGroups): void {
                $q->whereNull('customer_group');
                if ($allowedGroups !== []) {
                    $q->orWhereIn('customer_group', $allowedGroups);
                }
            })
            ->get();

        if ($tiers->isEmpty()) {
            return $basePrice;
        }

        // Prefer variation-specific over product-wide, customer-group-specific over general, and highest min_qty
        $matched = $tiers->sortByDesc(function (ProductPriceTier $tier) use ($variation): int {
            $variationScore = ($variation !== null && (int) $tier->variation_id === (int) $variation->id) ? 1000000 : 0;
            $groupScore = $tier->customer_group !== null ? 100000 : 0;

            return $variationScore + $groupScore + (int) $tier->min_qty;
        })->first();

        return $matched !== null ? round((float) $matched->price, 2) : $basePrice;
    }
}
