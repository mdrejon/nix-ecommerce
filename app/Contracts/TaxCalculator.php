<?php

namespace App\Contracts;

interface TaxCalculator
{
    /**
     * Calculate tax amount for a single cart/order line.
     *
     * @param  array<string, mixed>  $line
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     */
    public function forLine(array $line, array $address, array $context = []): float;

    /**
     * Calculate tax amount for a shipping cost.
     *
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     */
    public function forShipping(float $shippingCost, array $address, array $context = []): float;
}
