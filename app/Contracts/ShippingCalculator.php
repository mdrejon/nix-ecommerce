<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface ShippingCalculator
{
    /**
     * Resolve available shipping quotes for a vendor group and destination address.
     *
     * @param  array<string, mixed>  $vendorGroup
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     * @return Collection<int, array{id: ?int, code: string, name: string, type: string, cost: float, is_taxable: bool, is_free: bool}>
     */
    public function methodsFor(array $vendorGroup, array $address, array $context = []): Collection;
}
