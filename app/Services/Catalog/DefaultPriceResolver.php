<?php

namespace App\Services\Catalog;

use App\Contracts\PriceResolver;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;

class DefaultPriceResolver implements PriceResolver
{
    public function resolveUnitPrice(Product $product, ?ProductVariation $variation, int $qty, ?User $user = null): float
    {
        return $variation !== null ? (float) $variation->effective_price : (float) $product->effective_price;
    }
}
