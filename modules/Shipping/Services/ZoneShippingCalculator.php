<?php

namespace Modules\Shipping\Services;

use App\Contracts\ShippingCalculator;
use App\Services\Shipping\NullShippingCalculator;
use App\Support\SchemaState;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Collection;
use Modules\Shipping\Enums\FreeShippingRequirement;
use Modules\Shipping\Enums\ShippingCostType;
use Modules\Shipping\Enums\ShippingMethodType;
use Modules\Shipping\Models\ShippingMethod;
use Modules\Shipping\Models\ShippingZone;

class ZoneShippingCalculator implements ShippingCalculator
{
    public function __construct(protected SettingsRepository $settings) {}

    /**
     * @param  array<string, mixed>  $vendorGroup
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     * @return Collection<int, array{id: ?int, code: string, name: string, type: string, cost: float, is_taxable: bool, is_free: bool}>
     */
    public function methodsFor(array $vendorGroup, array $address, array $context = []): Collection
    {
        if (! SchemaState::hasTable('shipping_zones') || ! SchemaState::hasTable('shipping_methods')) {
            return app(NullShippingCalculator::class)->methodsFor($vendorGroup, $address, $context);
        }

        $zone = $this->matchZone($address);
        if ($zone === null) {
            return collect();
        }

        $vendorId = isset($vendorGroup['vendor_id']) && is_numeric($vendorGroup['vendor_id'])
            ? (int) $vendorGroup['vendor_id']
            : null;

        $vendorMethodsEnabled = (bool) $this->settings->get('shipping.vendor_methods', false);
        $methods = collect();

        if ($vendorId !== null && $vendorMethodsEnabled) {
            $methods = ShippingMethod::query()
                ->active()
                ->where('zone_id', $zone->id)
                ->where('vendor_id', $vendorId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        if ($methods->isEmpty()) {
            $methods = ShippingMethod::query()
                ->active()
                ->where('zone_id', $zone->id)
                ->whereNull('vendor_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        $freeCoupon = (bool) ($vendorGroup['free_shipping_coupon'] ?? false)
            || in_array($vendorId, (array) ($context['free_shipping_vendor_ids'] ?? []), true);

        return $methods
            ->map(fn (ShippingMethod $method): ?array => $this->quoteMethod($method, $vendorGroup, $freeCoupon))
            ->filter()
            ->values();
    }

    /**
     * Match most specific active zone (city > state > country > zip_pattern, then sort_order).
     *
     * @param  array<string, mixed>  $address
     */
    public function matchZone(array $address): ?ShippingZone
    {
        $countryId = isset($address['country_id']) && is_numeric($address['country_id']) ? (int) $address['country_id'] : null;
        if ($countryId === null) {
            return null;
        }

        $stateId = isset($address['state_id']) && is_numeric($address['state_id']) ? (int) $address['state_id'] : null;
        $cityId = isset($address['city_id']) && is_numeric($address['city_id']) ? (int) $address['city_id'] : null;
        $zip = trim((string) ($address['zip'] ?? ''));

        $candidates = ShippingZone::query()
            ->select('shipping_zones.*', 'l.zip_pattern', 'l.city_id as loc_city_id', 'l.state_id as loc_state_id')
            ->join('shipping_zone_locations as l', 'l.zone_id', '=', 'shipping_zones.id')
            ->where('shipping_zones.is_active', true)
            ->where('l.country_id', $countryId)
            ->where(function ($q) use ($stateId): void {
                $q->whereNull('l.state_id');
                if ($stateId !== null) {
                    $q->orWhere('l.state_id', $stateId);
                }
            })
            ->where(function ($q) use ($cityId): void {
                $q->whereNull('l.city_id');
                if ($cityId !== null) {
                    $q->orWhere('l.city_id', $cityId);
                }
            })
            ->orderByRaw('(l.zip_pattern IS NOT NULL) DESC')
            ->orderByRaw('(l.city_id IS NOT NULL) DESC')
            ->orderByRaw('(l.state_id IS NOT NULL) DESC')
            ->orderBy('shipping_zones.sort_order')
            ->orderBy('shipping_zones.id')
            ->get();

        foreach ($candidates as $candidate) {
            if ($this->zipMatches($candidate->zip_pattern, $zip)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function zipMatches(?string $pattern, string $zip): bool
    {
        if ($pattern === null || trim($pattern) === '') {
            return true;
        }

        if ($zip === '') {
            return false;
        }

        $patterns = array_filter(array_map('trim', explode(',', $pattern)));
        foreach ($patterns as $item) {
            if ($item === $zip) {
                return true;
            }

            if (str_ends_with($item, '*')) {
                $prefix = substr($item, 0, -1);
                if ($prefix !== '' && str_starts_with($zip, $prefix)) {
                    return true;
                }
            }

            if (str_contains($item, '-')) {
                [$start, $end] = array_pad(explode('-', $item, 2), 2, '');
                if (is_numeric($start) && is_numeric($end) && is_numeric($zip)) {
                    $z = (int) $zip;
                    if ($z >= (int) $start && $z <= (int) $end) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $vendorGroup
     * @return array{id: ?int, code: string, name: string, type: string, cost: float, is_taxable: bool, is_free: bool}|null
     */
    protected function quoteMethod(ShippingMethod $method, array $vendorGroup, bool $hasFreeCoupon): ?array
    {
        $subtotal = (float) ($vendorGroup['subtotal'] ?? 0.0);
        $items = (array) ($vendorGroup['items'] ?? []);

        if ($method->type === ShippingMethodType::FreeShipping) {
            $requirement = $method->free_requirement ?? FreeShippingRequirement::None;
            $minAmountOk = $method->min_amount === null || $subtotal >= (float) $method->min_amount;

            $qualifies = match ($requirement) {
                FreeShippingRequirement::None => true,
                FreeShippingRequirement::MinAmount => $minAmountOk,
                FreeShippingRequirement::Coupon => $hasFreeCoupon,
                FreeShippingRequirement::MinAmountOrCoupon => $minAmountOk || $hasFreeCoupon,
                FreeShippingRequirement::MinAmountAndCoupon => $minAmountOk && $hasFreeCoupon,
            };

            if (! $qualifies) {
                return null;
            }

            return [
                'id' => $method->id,
                'code' => 'method_'.$method->id,
                'name' => $method->name,
                'type' => $method->type->value,
                'cost' => 0.0,
                'is_taxable' => (bool) $method->is_taxable,
                'is_free' => true,
            ];
        }

        if ($hasFreeCoupon && $method->type === ShippingMethodType::FlatRate) {
            return [
                'id' => $method->id,
                'code' => 'method_'.$method->id,
                'name' => $method->name,
                'type' => $method->type->value,
                'cost' => 0.0,
                'is_taxable' => (bool) $method->is_taxable,
                'is_free' => true,
            ];
        }

        if ($method->type === ShippingMethodType::LocalPickup) {
            $cost = round((float) $method->cost, 2);

            return [
                'id' => $method->id,
                'code' => 'method_'.$method->id,
                'name' => $method->name,
                'type' => $method->type->value,
                'cost' => $cost,
                'is_taxable' => (bool) $method->is_taxable,
                'is_free' => $cost <= 0,
            ];
        }

        $totalQty = 0;
        $totalWeight = 0.0;
        $classExtra = 0.0;
        $seenClasses = [];
        $classCosts = is_array($method->class_costs) ? $method->class_costs : [];
        $costType = $method->cost_type ?? ShippingCostType::PerOrder;

        foreach ($items as $item) {
            if (array_key_exists('is_available', $item) && ! $item['is_available']) {
                continue;
            }

            $qty = max(1, (int) ($item['qty'] ?? 1));
            $weight = (float) ($item['weight'] ?? 0.0);
            $classId = $item['shipping_class_id'] ?? null;

            $totalQty += $qty;
            $totalWeight += $weight * $qty;

            if ($classId !== null && isset($classCosts[(string) $classId])) {
                $clsFee = (float) $classCosts[(string) $classId];
                if ($costType === ShippingCostType::PerItem) {
                    $classExtra += $clsFee * $qty;
                } elseif (! in_array((int) $classId, $seenClasses, true)) {
                    $classExtra += $clsFee;
                    $seenClasses[] = (int) $classId;
                }
            }
        }

        $baseCost = match ($costType) {
            ShippingCostType::PerOrder => (float) $method->cost,
            ShippingCostType::PerItem => (float) $method->cost * $totalQty,
            ShippingCostType::PerWeight => (float) $method->cost * $totalWeight,
            ShippingCostType::Percent => round($subtotal * ((float) $method->cost / 100), 2),
        };

        $finalCost = round(max(0.0, $baseCost + $classExtra), 2);

        return [
            'id' => $method->id,
            'code' => 'method_'.$method->id,
            'name' => $method->name,
            'type' => $method->type->value,
            'cost' => $finalCost,
            'is_taxable' => (bool) $method->is_taxable,
            'is_free' => $finalCost <= 0,
        ];
    }
}
