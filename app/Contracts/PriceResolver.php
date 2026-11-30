<?php

namespace App\Contracts;

use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;

interface PriceResolver
{
    public function resolveUnitPrice(Product $product, ?ProductVariation $variation, int $qty, ?User $user = null): float;
}
