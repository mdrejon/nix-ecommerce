<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingCalculator;
use Illuminate\Support\Collection;

class NullShippingCalculator implements ShippingCalculator
{
    /**
     * @param  array<string, mixed>  $vendorGroup
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     * @return Collection<int, array{id: ?int, code: string, name: string, type: string, cost: float, is_taxable: bool, is_free: bool}>
     */
    public function methodsFor(array $vendorGroup, array $address, array $context = []): Collection
    {
        return collect([
            [
                'id' => null,
                'code' => 'standard',
                'name' => __('Standard'),
                'type' => 'free_shipping',
                'cost' => 0.0,
                'is_taxable' => false,
                'is_free' => true,
            ],
        ]);
    }
}
