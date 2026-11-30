<?php

namespace App\Services\Marketing;

use App\Enums\CouponScope;
use App\Enums\DiscountType;
use App\Models\Cart;
use App\Models\CartCoupon;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function __construct(protected SettingsRepository $settings) {}

    /**
     * Validate a coupon code against a cart and return the coupon plus eligible cart lines.
     *
     * @param  array<string, mixed>  $summary
     * @return array{coupon: Coupon, eligible_lines: list<array<string, mixed>>, discount: float, line_discounts: array<int, float>, free_shipping: bool}
     */
    public function validate(string $code, Cart $cart, array $summary, ?User $user = null, bool $checkMultiplicity = true): array
    {
        $normalizedCode = strtoupper(trim($code));

        $coupon = Coupon::query()
            ->with('items')
            ->where('code', $normalizedCode)
            ->first();

        if ($coupon === null || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'code' => __('Invalid or inactive coupon code.'),
            ]);
        }

        if (! $coupon->isWithinSchedule()) {
            throw ValidationException::withMessages([
                'code' => __('This coupon is not active at this time.'),
            ]);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'code' => __('This coupon has reached its usage limit.'),
            ]);
        }

        if ($coupon->usage_limit_per_user !== null) {
            if ($user === null) {
                throw ValidationException::withMessages([
                    'code' => __('Please sign in to use this coupon.'),
                ]);
            }

            $userUsage = CouponRedemption::query()
                ->where('coupon_id', $coupon->id)
                ->where('user_id', $user->id)
                ->count();

            if ($userUsage >= $coupon->usage_limit_per_user) {
                throw ValidationException::withMessages([
                    'code' => __('You have already reached the usage limit for this coupon.'),
                ]);
            }
        }

        $eligibleLines = $this->resolveEligibleLines($coupon, $summary);
        if ($eligibleLines === []) {
            throw ValidationException::withMessages([
                'code' => __('This coupon does not apply to any items in your cart.'),
            ]);
        }

        $eligibleSubtotal = round(array_sum(array_column($eligibleLines, 'line_total')), 2);
        if ($coupon->min_spend !== null && $eligibleSubtotal < (float) $coupon->min_spend) {
            throw ValidationException::withMessages([
                'code' => __('Minimum spend of :amount is required for eligible items.', [
                    'amount' => number_format((float) $coupon->min_spend, 2),
                ]),
            ]);
        }

        if ($checkMultiplicity) {
            $this->assertMultiplicityAllowed($coupon, $cart);
        }

        $distribution = $this->distributeDiscount($coupon, $eligibleLines);

        return [
            'coupon' => $coupon,
            'eligible_lines' => $eligibleLines,
            'discount' => $distribution['discount'],
            'line_discounts' => $distribution['line_discounts'],
            'free_shipping' => (bool) $coupon->allow_free_shipping,
        ];
    }

    /**
     * Apply a coupon code to the cart after full §5.3 validation.
     *
     * @param  array<string, mixed>  $summary
     */
    public function apply(string $code, Cart $cart, array $summary, ?User $user = null): Coupon
    {
        $result = $this->validate($code, $cart, $summary, $user, checkMultiplicity: true);
        $coupon = $result['coupon'];

        CartCoupon::query()->firstOrCreate([
            'cart_id' => $cart->id,
            'coupon_id' => $coupon->id,
        ]);

        $cart->update(['last_activity_at' => now()]);

        return $coupon;
    }

    public function remove(Cart $cart, string $code): void
    {
        $normalized = strtoupper(trim($code));
        $coupon = Coupon::query()->where('code', $normalized)->first();

        if ($coupon !== null) {
            CartCoupon::query()
                ->where('cart_id', $cart->id)
                ->where('coupon_id', $coupon->id)
                ->delete();
        }
    }

    /**
     * Distribute coupon discount proportionally across eligible lines, placing any rounding remainder on the last line.
     *
     * @param  list<array<string, mixed>>  $eligibleLines
     * @return array{discount: float, line_discounts: array<int, float>}
     */
    public function distributeDiscount(Coupon $coupon, array $eligibleLines): array
    {
        $eligibleSubtotal = round(array_sum(array_column($eligibleLines, 'line_total')), 2);
        if ($eligibleSubtotal <= 0 || $eligibleLines === []) {
            return ['discount' => 0.0, 'line_discounts' => []];
        }

        if ($coupon->discount_type === DiscountType::Percentage) {
            $raw = round($eligibleSubtotal * ((float) $coupon->discount_amount / 100), 2);
            if ($coupon->max_discount_amount !== null) {
                $raw = min($raw, (float) $coupon->max_discount_amount);
            }
            $totalDiscount = min($raw, $eligibleSubtotal);
        } else {
            $totalDiscount = min((float) $coupon->discount_amount, $eligibleSubtotal);
        }

        $totalDiscount = round(max(0.0, $totalDiscount), 2);
        $lineDiscounts = [];
        $allocated = 0.0;
        $lastIndex = count($eligibleLines) - 1;

        foreach ($eligibleLines as $index => $line) {
            $lineId = (int) $line['id'];
            $lineTotal = (float) $line['line_total'];

            if ($index === $lastIndex) {
                $share = min($lineTotal, max(0.0, round($totalDiscount - $allocated, 2)));
            } else {
                $share = min($lineTotal, round($totalDiscount * ($lineTotal / $eligibleSubtotal), 2));
                $allocated = round($allocated + $share, 2);
            }

            $lineDiscounts[$lineId] = $share;
        }

        return [
            'discount' => round(array_sum($lineDiscounts), 2),
            'line_discounts' => $lineDiscounts,
        ];
    }

    /**
     * Evaluate all coupons currently attached to a cart against live cart summary.
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    public function evaluateCartSummary(Cart $cart, array $summary, ?User $user = null): array
    {
        $attached = $cart->cartCoupons()->with('coupon.items')->get();
        if ($attached->isEmpty()) {
            return $summary;
        }

        $totalDiscount = 0.0;
        $lineDiscounts = [];
        $appliedCoupons = [];
        $freeShippingVendors = [];

        foreach ($attached as $pivot) {
            $coupon = $pivot->coupon;
            if ($coupon === null) {
                continue;
            }

            try {
                $evaluated = $this->validate($coupon->code, $cart, $summary, $user, checkMultiplicity: false);
            } catch (ValidationException $e) {
                continue;
            }

            $totalDiscount = round($totalDiscount + $evaluated['discount'], 2);

            foreach ($evaluated['line_discounts'] as $itemId => $amount) {
                $lineDiscounts[$itemId] = round(($lineDiscounts[$itemId] ?? 0.0) + $amount, 2);
            }

            if ($evaluated['free_shipping']) {
                foreach ($evaluated['eligible_lines'] as $line) {
                    $freeShippingVendors[] = $line['vendor_id'];
                }
            }

            $appliedCoupons[] = [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'name' => $coupon->name,
                'vendor_id' => $coupon->vendor_id,
                'discount' => $evaluated['discount'],
                'allow_free_shipping' => (bool) $coupon->allow_free_shipping,
            ];
        }

        // Attach per-item discount snapshot while capping at line_total
        foreach ($summary['groups'] as $gIdx => $group) {
            $groupDiscount = 0.0;
            foreach ($group['items'] as $iIdx => $item) {
                $itemDiscount = min((float) $item['line_total'], (float) ($lineDiscounts[$item['id']] ?? 0.0));
                $summary['groups'][$gIdx]['items'][$iIdx]['discount'] = $itemDiscount;
                $groupDiscount = round($groupDiscount + $itemDiscount, 2);
            }
            $summary['groups'][$gIdx]['discount'] = $groupDiscount;
        }

        $summary['discount'] = min((float) $summary['subtotal'], $totalDiscount);
        $summary['coupons'] = $appliedCoupons;
        $summary['free_shipping_vendor_ids'] = array_values(array_unique($freeShippingVendors, SORT_REGULAR));

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return list<array<string, mixed>>
     */
    protected function resolveEligibleLines(Coupon $coupon, array $summary): array
    {
        $includedProducts = $coupon->items->where('is_excluded', false)->where('item_type', 'product')->pluck('item_id')->map('intval')->all();
        $excludedProducts = $coupon->items->where('is_excluded', true)->where('item_type', 'product')->pluck('item_id')->map('intval')->all();

        $includedCategoryIds = $this->expandCategoryIds(
            $coupon->items->where('is_excluded', false)->where('item_type', 'category')->pluck('item_id')->map('intval')->all()
        );
        $excludedCategoryIds = $this->expandCategoryIds(
            $coupon->items->where('is_excluded', true)->where('item_type', 'category')->pluck('item_id')->map('intval')->all()
        );

        $includedVendors = $coupon->items->where('is_excluded', false)->where('item_type', 'vendor')->pluck('item_id')->map('intval')->all();
        $excludedVendors = $coupon->items->where('is_excluded', true)->where('item_type', 'vendor')->pluck('item_id')->map('intval')->all();

        // Preload product categories for category-scoped checks
        $allProductIds = [];
        foreach ($summary['groups'] as $group) {
            foreach ($group['items'] as $item) {
                $allProductIds[] = (int) $item['product_id'];
            }
        }

        $productCategories = $allProductIds === []
            ? []
            : DB::table('category_product')
                ->whereIn('product_id', array_unique($allProductIds))
                ->get(['product_id', 'category_id'])
                ->groupBy('product_id')
                ->map(fn ($rows): array => $rows->pluck('category_id')->map('intval')->all())
                ->all();

        $eligible = [];

        foreach ($summary['groups'] as $group) {
            $vendorId = $group['vendor_id'] !== null ? (int) $group['vendor_id'] : null;

            // Vendor coupon only applies to its own vendor's lines
            if ($coupon->vendor_id !== null && $vendorId !== (int) $coupon->vendor_id) {
                continue;
            }

            foreach ($group['items'] as $item) {
                if (! ($item['is_available'] ?? false)) {
                    continue;
                }

                $productId = (int) $item['product_id'];
                $cats = $productCategories[$productId] ?? [];

                if (in_array($productId, $excludedProducts, true)) {
                    continue;
                }
                if ($excludedCategoryIds !== [] && array_intersect($cats, $excludedCategoryIds) !== []) {
                    continue;
                }
                if ($vendorId !== null && in_array($vendorId, $excludedVendors, true)) {
                    continue;
                }

                $matchesScope = match ($coupon->applies_to) {
                    CouponScope::All => true,
                    CouponScope::Products => in_array($productId, $includedProducts, true),
                    CouponScope::Categories => array_intersect($cats, $includedCategoryIds) !== [],
                    CouponScope::Vendors => $vendorId !== null && in_array($vendorId, $includedVendors, true),
                };

                if ($matchesScope) {
                    $item['vendor_id'] = $vendorId;
                    $eligible[] = $item;
                }
            }
        }

        return $eligible;
    }

    /**
     * @param  list<int>  $categoryIds
     * @return list<int>
     */
    protected function expandCategoryIds(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $expanded = [];
        $categories = Category::query()->whereIn('id', $categoryIds)->get();
        foreach ($categories as $category) {
            foreach ($category->descendantIds(includeSelf: true) as $id) {
                $expanded[] = $id;
            }
        }

        return array_values(array_unique($expanded));
    }

    protected function assertMultiplicityAllowed(Coupon $coupon, Cart $cart): void
    {
        $existingCoupons = $cart->cartCoupons()
            ->with('coupon')
            ->get()
            ->pluck('coupon')
            ->filter()
            ->reject(fn (Coupon $c): bool => (int) $c->id === (int) $coupon->id);

        if ($existingCoupons->isEmpty()) {
            return;
        }

        if (! (bool) $this->settings->get('coupon.allow_multiple', false)) {
            throw ValidationException::withMessages([
                'code' => __('Only one coupon can be applied per order.'),
            ]);
        }

        if ($coupon->vendor_id === null && $existingCoupons->contains(fn (Coupon $c): bool => $c->vendor_id === null)) {
            throw ValidationException::withMessages([
                'code' => __('Only one platform coupon can be applied at a time.'),
            ]);
        }

        if ($coupon->vendor_id !== null && $existingCoupons->contains(fn (Coupon $c): bool => (int) $c->vendor_id === (int) $coupon->vendor_id)) {
            throw ValidationException::withMessages([
                'code' => __('Only one coupon per vendor can be applied at a time.'),
            ]);
        }
    }
}
