<?php

namespace App\Contracts;

interface StockKeeper
{
    /**
     * Deduct stock for an order line inside a transaction (locking stock rows).
     *
     * @param  array<string, mixed>  $context
     */
    public function deduct(int $productId, ?int $variationId, int $qty, ?int $vendorId = null, array $context = []): void;

    /**
     * Restore stock (e.g. on cancellation or timeout) inside a transaction.
     *
     * @param  array<string, mixed>  $context
     */
    public function restore(int $productId, ?int $variationId, int $qty, ?int $vendorId = null, array $context = []): void;
}
