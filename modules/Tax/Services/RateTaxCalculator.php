<?php

namespace Modules\Tax\Services;

use App\Contracts\TaxCalculator;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Modules\Tax\Models\TaxClass;
use Modules\Tax\Models\TaxRate;

class RateTaxCalculator implements TaxCalculator
{
    public function __construct(protected SettingsRepository $settings) {}

    /**
     * @param  array<string, mixed>  $line
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     */
    public function forLine(array $line, array $address, array $context = []): float
    {
        if (! $this->isTaxEnabled()) {
            return 0.0;
        }

        $taxClassId = isset($line['tax_class_id']) && is_numeric($line['tax_class_id'])
            ? (int) $line['tax_class_id']
            : $this->defaultTaxClassId();

        if ($taxClassId === null) {
            return 0.0;
        }

        $lineTotal = max(0.0, (float) ($line['line_total'] ?? 0.0) - (float) ($line['discount'] ?? 0.0));
        if ($lineTotal <= 0) {
            return 0.0;
        }

        $rates = $this->matchedRates($taxClassId, $address, shippingOnly: false);

        return $this->computeTaxAmount($lineTotal, $rates);
    }

    /**
     * @param  array<string, mixed>  $address
     * @param  array<string, mixed>  $context
     */
    public function forShipping(float $shippingCost, array $address, array $context = []): float
    {
        if (! $this->isTaxEnabled() || $shippingCost <= 0) {
            return 0.0;
        }

        $shippingClassId = $this->settings->get('tax.shipping_tax_class');
        $taxClassId = is_numeric($shippingClassId) ? (int) $shippingClassId : $this->defaultTaxClassId();

        if ($taxClassId === null) {
            return 0.0;
        }

        $rates = $this->matchedRates($taxClassId, $address, shippingOnly: true);

        return $this->computeTaxAmount($shippingCost, $rates);
    }

    /**
     * @param  Collection<int, TaxRate>  $rates
     */
    public function computeTaxAmount(float $amount, Collection $rates): float
    {
        if ($rates->isEmpty() || $amount <= 0) {
            return 0.0;
        }

        $pricesIncludeTax = (bool) $this->settings->get('tax.prices_include_tax', false);
        $nonCompound = $rates->where('is_compound', false);
        $compound = $rates->where('is_compound', true);

        if ($pricesIncludeTax) {
            $baseRateSum = $nonCompound->sum(fn (TaxRate $r): float => (float) $r->rate / 100.0);
            $multiplier = 1.0 + $baseRateSum;

            foreach ($compound as $rate) {
                $multiplier *= (1.0 + ((float) $rate->rate / 100.0));
            }

            if ($multiplier <= 1.0) {
                return 0.0;
            }

            return round($amount - ($amount / $multiplier), 2);
        }

        $baseRateSum = $nonCompound->sum(fn (TaxRate $r): float => (float) $r->rate / 100.0);
        $baseTax = $amount * $baseRateSum;
        $runningTotal = $amount + $baseTax;
        $totalTax = $baseTax;

        foreach ($compound as $rate) {
            $stepTax = $runningTotal * ((float) $rate->rate / 100.0);
            $totalTax += $stepTax;
            $runningTotal += $stepTax;
        }

        return round(max(0.0, $totalTax), 2);
    }

    /**
     * @param  array<string, mixed>  $address
     * @return Collection<int, TaxRate>
     */
    public function matchedRates(int $taxClassId, array $address, bool $shippingOnly = false): Collection
    {
        $countryId = isset($address['country_id']) && is_numeric($address['country_id']) ? (int) $address['country_id'] : null;
        $stateId = isset($address['state_id']) && is_numeric($address['state_id']) ? (int) $address['state_id'] : null;
        $city = strtolower(trim((string) ($address['city_name'] ?? $address['city'] ?? '')));
        $postcode = trim((string) ($address['zip'] ?? $address['postcode'] ?? ''));

        $candidates = TaxRate::query()
            ->where('tax_class_id', $taxClassId)
            ->when($shippingOnly, fn ($q) => $q->where('applies_to_shipping', true))
            ->where(function ($q) use ($countryId): void {
                $q->whereNull('country_id');
                if ($countryId !== null) {
                    $q->orWhere('country_id', $countryId);
                }
            })
            ->where(function ($q) use ($stateId): void {
                $q->whereNull('state_id');
                if ($stateId !== null) {
                    $q->orWhere('state_id', $stateId);
                }
            })
            ->orderBy('priority')
            ->orderByRaw('(postcode IS NOT NULL) DESC')
            ->orderByRaw('(city IS NOT NULL) DESC')
            ->orderByRaw('(state_id IS NOT NULL) DESC')
            ->orderByRaw('(country_id IS NOT NULL) DESC')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $matching = $candidates->filter(function (TaxRate $rate) use ($city, $postcode): bool {
            $rateCity = strtolower(trim((string) ($rate->city ?? '')));
            if ($rateCity !== '' && $rateCity !== $city) {
                return false;
            }

            return $this->postcodeMatches($rate->postcode, $postcode);
        });

        // Pick the highest-specificity rate per priority bucket
        return $matching
            ->groupBy('priority')
            ->map(fn (Collection $group): TaxRate => $group->first())
            ->sortBy('priority')
            ->values();
    }

    protected function postcodeMatches(?string $pattern, string $postcode): bool
    {
        if ($pattern === null || trim($pattern) === '') {
            return true;
        }

        if ($postcode === '') {
            return false;
        }

        foreach (array_filter(array_map('trim', explode(',', $pattern))) as $item) {
            if ($item === $postcode) {
                return true;
            }

            if (str_ends_with($item, '*')) {
                $prefix = substr($item, 0, -1);
                if ($prefix !== '' && str_starts_with($postcode, $prefix)) {
                    return true;
                }
            }

            if (str_contains($item, '-')) {
                [$start, $end] = array_pad(explode('-', $item, 2), 2, '');
                if (is_numeric($start) && is_numeric($end) && is_numeric($postcode)) {
                    $num = (int) $postcode;
                    if ($num >= (int) $start && $num <= (int) $end) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    protected function isTaxEnabled(): bool
    {
        return Schema::hasTable('tax_classes')
            && Schema::hasTable('tax_rates')
            && (bool) $this->settings->get('tax.enabled', false);
    }

    protected function defaultTaxClassId(): ?int
    {
        return TaxClass::query()->where('is_default', true)->value('id')
            ?? TaxClass::query()->orderBy('id')->value('id');
    }
}
