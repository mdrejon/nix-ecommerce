<?php

namespace App\Services\Tax;

use App\Contracts\TaxCalculator;

class NullTaxCalculator implements TaxCalculator
{
    /**
     * @param  array<string, mixed>  $line
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     */
    public function forLine(array $line, array $address, array $context = []): float
    {
        return 0.0;
    }

    /**
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     */
    public function forShipping(float $shippingCost, array $address, array $context = []): float
    {
        return 0.0;
    }
}
