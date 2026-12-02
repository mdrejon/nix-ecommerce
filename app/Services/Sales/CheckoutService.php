<?php

namespace App\Services\Sales;

use App\Contracts\PriceResolver;
use App\Contracts\ShippingCalculator;
use App\Contracts\StockKeeper;
use App\Contracts\SubscriptionGuard;
use App\Contracts\TaxCalculator;
use App\Enums\AddressType;
use App\Enums\BackorderPolicy;
use App\Enums\EarningStatus;
use App\Enums\OrderChannel;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Events\Orders\OrderPlaced;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\SubOrder;
use App\Models\User;
use App\Services\Marketing\CouponService;
use App\Services\Storefront\CartService;
use App\Support\SchemaState;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\GeoLocale\Models\City;
use Modules\GeoLocale\Models\Country;
use Modules\GeoLocale\Models\State;

class CheckoutService
{
    public function __construct(
        protected CartService $cartService,
        protected CouponService $couponService,
        protected ShippingCalculator $shippingCalculator,
        protected TaxCalculator $taxCalculator,
        protected StockKeeper $stockKeeper,
        protected SettingsRepository $settings,
    ) {}

    /**
     * Place a multi-vendor order inside one database transaction (§5.5).
     *
     * @param  array<string, mixed>  $payload
     */
    public function place(array $payload, Cart $cart, ?User $user = null): Order
    {
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = (string) Str::uuid();
        }

        $existingOrder = Order::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existingOrder !== null) {
            return $existingOrder->load(['subOrders.items', 'addresses', 'status']);
        }

        return DB::transaction(function () use ($payload, $cart, $user, $idempotencyKey): Order {
            // Double-check idempotency inside transaction lock boundary
            $existing = Order::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing->load(['subOrders.items', 'addresses', 'status']);
            }

            $items = $cart->items()->orderBy('id')->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => __('Your shopping cart is empty.'),
                ]);
            }

            // Lock products & variations and validate stock/price live from DB
            $lockedLines = [];
            foreach ($items as $item) {
                /** @var CartItem $item */
                $product = Product::query()
                    ->with(['vendor', 'thumbnail:id,disk,directory,filename,conversions', 'categories'])
                    ->lockForUpdate()
                    ->find($item->product_id);

                if ($product === null || $product->trashed() || $product->status !== ProductStatus::Published) {
                    throw ValidationException::withMessages([
                        'cart' => __('One or more products in your cart are no longer available.'),
                    ]);
                }

                if ($product->vendor_id !== null && ($product->vendor === null || $product->vendor->trashed() || $product->vendor->status !== VendorStatus::Active)) {
                    throw ValidationException::withMessages([
                        'cart' => __(':name vendor is currently unavailable.', ['name' => $product->name]),
                    ]);
                }

                $variation = null;
                if ($product->type === ProductType::Variable) {
                    $variation = ProductVariation::query()
                        ->with('attributeValues.attribute')
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->find($item->variation_id);

                    if ($variation === null || ! $variation->is_active) {
                        throw ValidationException::withMessages([
                            'cart' => __('Selected variation for :name is unavailable.', ['name' => $product->name]),
                        ]);
                    }
                }

                $qty = (int) $item->qty;
                $minQty = max(1, (int) ($product->min_order_qty ?: 1));
                if ($qty < $minQty) {
                    throw ValidationException::withMessages([
                        'cart' => __('Minimum quantity for :name is :qty.', ['name' => $product->name, 'qty' => $minQty]),
                    ]);
                }

                $maxQty = $product->sold_individually ? 1 : ($product->max_order_qty ? (int) $product->max_order_qty : null);
                if ($maxQty !== null && $qty > $maxQty) {
                    throw ValidationException::withMessages([
                        'cart' => __('Maximum order quantity for :name is :qty.', ['name' => $product->name, 'qty' => $maxQty]),
                    ]);
                }

                $stockManaged = $variation !== null ? true : (bool) $product->manage_stock;
                if ($stockManaged && $product->backorders === BackorderPolicy::No) {
                    $availableQty = $variation !== null ? (int) $variation->stock_qty : (int) $product->stock_qty;
                    $stockStatus = $variation !== null ? $variation->stock_status : $product->stock_status;

                    if ($stockStatus === StockStatus::OutOfStock || $availableQty < $qty) {
                        throw ValidationException::withMessages([
                            'cart' => __('Insufficient stock for :name.', ['name' => $product->name]),
                        ]);
                    }
                }

                $unitPrice = app(PriceResolver::class)->resolveUnitPrice($product, $variation, $qty, $user);
                $lineSubtotal = round($unitPrice * $qty, 2);

                $lockedLines[] = [
                    'id' => $item->id,
                    'product_id' => $product->id,
                    'variation_id' => $variation?->id,
                    'vendor_id' => $product->vendor_id,
                    'product' => $product,
                    'variation' => $variation,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineSubtotal,
                    'weight' => (float) ($product->weight ?? 0),
                    'shipping_class_id' => $product->shipping_class_id ? (int) $product->shipping_class_id : null,
                    'tax_class_id' => $product->tax_class_id ? (int) $product->tax_class_id : null,
                    'is_available' => true,
                ];
            }

            $billingData = $this->resolveAddressData($payload, 'billing', $user);
            $sameAsBilling = (bool) ($payload['same_as_billing'] ?? true);
            $shippingData = $sameAsBilling ? $billingData : $this->resolveAddressData($payload, 'shipping', $user);

            if ($user !== null && ! empty($payload['save_address'])) {
                $this->persistUserAddress($user, $shippingData);
            }

            // Re-validate attached coupons inside transaction with coupon row locks
            $couponAllocations = $this->evaluateCouponsLocked($cart, $lockedLines, $user);
            $lineDiscounts = $couponAllocations['line_discounts'];
            $freeShippingVendors = $couponAllocations['free_shipping_vendor_ids'];
            $couponRedemptionPlan = $couponAllocations['redemptions'];

            $posDiscount = round((float) ($payload['pos_discount'] ?? 0), 2);
            if ($posDiscount > 0) {
                $totalRemainingAfterCoupons = 0.0;
                foreach ($lockedLines as $line) {
                    $totalRemainingAfterCoupons += max(0.0, (float) $line['line_total'] - (float) ($lineDiscounts[$line['id']] ?? 0.0));
                }

                $appliedTotal = min($posDiscount, $totalRemainingAfterCoupons);
                if ($appliedTotal > 0 && $totalRemainingAfterCoupons > 0) {
                    $remainingToDistribute = $appliedTotal;
                    $lastIdx = count($lockedLines) - 1;
                    foreach ($lockedLines as $idx => $line) {
                        $lineCap = max(0.0, (float) $line['line_total'] - (float) ($lineDiscounts[$line['id']] ?? 0.0));
                        $share = $idx === $lastIdx
                            ? min($lineCap, $remainingToDistribute)
                            : min($lineCap, round($appliedTotal * ($lineCap / $totalRemainingAfterCoupons), 2));
                        $lineDiscounts[$line['id']] = round((float) ($lineDiscounts[$line['id']] ?? 0.0) + $share, 2);
                        $remainingToDistribute = round($remainingToDistribute - $share, 2);
                    }
                }
            }

            $skipShipping = (bool) ($payload['skip_shipping'] ?? false)
                || ($payload['channel'] ?? null) === OrderChannel::Pos
                || ($payload['channel'] ?? null) === OrderChannel::Pos->value;

            // Group lines by vendor_id (null = in-house)
            $groupedLines = [];
            foreach ($lockedLines as $line) {
                $vKey = $line['vendor_id'] !== null ? (string) $line['vendor_id'] : 'in_house';
                $groupedLines[$vKey]['vendor_id'] = $line['vendor_id'];
                $groupedLines[$vKey]['lines'][] = $line;
            }

            $taxBasedOn = (string) $this->settings->get('tax.calculate_based_on', 'shipping');
            $taxAddress = $taxBasedOn === 'billing' ? $billingData : $shippingData;
            $pricesIncludeTax = (bool) $this->settings->get('tax.prices_include_tax', false);
            $taxReceiver = (string) $this->settings->get('vendor.tax_receiver', 'vendor');
            $shippingReceiver = (string) $this->settings->get('vendor.shipping_receiver', 'vendor');
            $selectedShipping = (array) ($payload['shipping_methods'] ?? []);

            $pendingStatus = $this->resolvePendingStatus();
            $currencyCode = (string) $this->settings->get('general.default_currency', $cart->currency ?: 'BDT');
            $exchangeRate = 1.0;

            $orderNumber = $this->generateOrderNumber();
            $customerName = trim($billingData['first_name'].' '.($billingData['last_name'] ?? ''));

            $orderSubtotal = 0.0;
            $orderDiscountTotal = 0.0;
            $orderShippingTotal = 0.0;
            $orderTaxTotal = 0.0;
            $orderGrandTotal = 0.0;

            $preparedSubOrders = [];
            $subIndex = 1;

            foreach ($groupedLines as $vKey => $group) {
                $vendorId = $group['vendor_id'];
                $lines = $group['lines'];
                $groupSubtotal = round(array_sum(array_column($lines, 'line_total')), 2);
                $groupDiscount = 0.0;

                foreach ($lines as $line) {
                    $groupDiscount = round($groupDiscount + min($line['line_total'], (float) ($lineDiscounts[$line['id']] ?? 0.0)), 2);
                }

                if ($skipShipping) {
                    $chosenQuote = ['code' => 'pos', 'name' => __('POS Pickup'), 'cost' => 0.0, 'is_taxable' => false];
                } else {
                    $quotes = $this->shippingCalculator->methodsFor([
                        'vendor_id' => $vendorId,
                        'subtotal' => $groupSubtotal,
                        'discount' => $groupDiscount,
                        'items' => $lines,
                        'free_shipping_coupon' => in_array($vendorId, $freeShippingVendors, true),
                    ], $shippingData, [
                        'free_shipping_vendor_ids' => $freeShippingVendors,
                    ]);

                    $requestedCode = $selectedShipping[$vKey] ?? ($vendorId !== null ? ($selectedShipping[(string) $vendorId] ?? null) : ($selectedShipping[''] ?? null));
                    $chosenQuote = $this->pickShippingQuote($quotes->all(), $requestedCode);
                }

                $shippingCost = (float) ($chosenQuote['cost'] ?? 0.0);
                $shippingTax = ! empty($chosenQuote['is_taxable'])
                    ? $this->taxCalculator->forShipping($shippingCost, $taxAddress)
                    : 0.0;

                $groupTax = $shippingTax;
                $groupCommission = 0.0;
                $preparedItems = [];

                foreach ($lines as $line) {
                    $itemDiscount = min($line['line_total'], (float) ($lineDiscounts[$line['id']] ?? 0.0));
                    $itemTax = $this->taxCalculator->forLine([
                        'product_id' => $line['product_id'],
                        'tax_class_id' => $line['tax_class_id'],
                        'qty' => $line['qty'],
                        'unit_price' => $line['unit_price'],
                        'line_total' => $line['line_total'],
                        'discount' => $itemDiscount,
                    ], $taxAddress);

                    $taxAdditive = $pricesIncludeTax ? 0.0 : $itemTax;
                    $itemTotal = round($line['line_total'] - $itemDiscount + $taxAdditive, 2);

                    $commRate = $vendorId !== null ? $this->resolveCommissionRate($line['product']) : 0.0;
                    $commAmount = $vendorId !== null
                        ? round(max(0.0, ($line['line_total'] - $itemDiscount) * ($commRate / 100)), 2)
                        : 0.0;

                    $groupTax = round($groupTax + $itemTax, 2);
                    $groupCommission = round($groupCommission + $commAmount, 2);

                    /** @var Product $product */
                    $product = $line['product'];
                    /** @var ProductVariation|null $variation */
                    $variation = $line['variation'];
                    $variationLabel = null;
                    if ($variation !== null) {
                        $variationLabel = $variation->attributeValues
                            ->map(fn ($av): string => ($av->attribute?->name ? $av->attribute->name.': ' : '').$av->value)
                            ->implode(' / ');
                    }

                    $preparedItems[] = [
                        'vendor_id' => $vendorId,
                        'product_id' => $product->id,
                        'variation_id' => $variation?->id,
                        'product_name' => $product->name,
                        'sku' => $variation?->sku ?? $product->sku,
                        'variation_label' => $variationLabel ?: null,
                        'image_url' => $variation?->image?->url ?? $product->thumbnail?->url,
                        'qty' => $line['qty'],
                        'unit_price' => $line['unit_price'],
                        'cost_price' => $product->cost_price !== null ? (float) $product->cost_price : null,
                        'subtotal' => $line['line_total'],
                        'discount' => $itemDiscount,
                        'tax' => $itemTax,
                        'total' => $itemTotal,
                        'commission_rate' => $commRate,
                        'commission_amount' => $commAmount,
                        'is_digital' => (bool) $product->is_downloadable,
                        'is_refundable' => (bool) $product->is_refundable,
                    ];
                }

                $subTaxAdditive = $pricesIncludeTax ? $shippingTax : $groupTax;
                $subGrandTotal = round($groupSubtotal - $groupDiscount + $shippingCost + $subTaxAdditive, 2);

                $vendorEarning = 0.0;
                if ($vendorId !== null) {
                    $vendorEarning = round($groupSubtotal - $groupDiscount - $groupCommission, 2);
                    if ($taxReceiver === 'vendor') {
                        $vendorEarning = round($vendorEarning + $groupTax, 2);
                    }
                    if ($shippingReceiver === 'vendor') {
                        $vendorEarning = round($vendorEarning + $shippingCost, 2);
                    }
                    $vendorEarning = max(0.0, $vendorEarning);
                }

                $orderSubtotal = round($orderSubtotal + $groupSubtotal, 2);
                $orderDiscountTotal = round($orderDiscountTotal + $groupDiscount, 2);
                $orderShippingTotal = round($orderShippingTotal + $shippingCost, 2);
                $orderTaxTotal = round($orderTaxTotal + $groupTax, 2);
                $orderGrandTotal = round($orderGrandTotal + $subGrandTotal, 2);

                $preparedSubOrders[] = [
                    'vendor_id' => $vendorId,
                    'number' => $orderNumber.'-'.$subIndex++,
                    'order_status_id' => $pendingStatus->id,
                    'subtotal' => $groupSubtotal,
                    'discount_total' => $groupDiscount,
                    'shipping_total' => $shippingCost,
                    'tax_total' => $groupTax,
                    'grand_total' => $subGrandTotal,
                    'commission_total' => $groupCommission,
                    'vendor_earning' => $vendorEarning,
                    'shipping_method_code' => $chosenQuote['code'] ?? 'standard',
                    'shipping_method_name' => $chosenQuote['name'] ?? __('Standard'),
                    'earning_status' => EarningStatus::None,
                    'items' => $preparedItems,
                ];
            }

            $orderAttributes = [
                'number' => $orderNumber,
                'user_id' => $user?->id,
                'channel' => $payload['channel'] ?? OrderChannel::Web,
                'order_status_id' => $pendingStatus->id,
                'payment_status' => PaymentStatus::Unpaid,
                'payment_method' => $payload['payment_method'] ?? 'cod',
                'currency' => $currencyCode,
                'exchange_rate' => $exchangeRate,
                'subtotal' => $orderSubtotal,
                'discount_total' => $orderDiscountTotal,
                'shipping_total' => $orderShippingTotal,
                'tax_total' => $orderTaxTotal,
                'grand_total' => $orderGrandTotal,
                'customer_name' => $customerName !== '' ? $customerName : ($user?->name ?? 'Guest Customer'),
                'customer_email' => $billingData['email'] ?? $user?->email,
                'customer_phone' => $billingData['phone'],
                'note' => $payload['note'] ?? null,
                'ip' => $payload['ip'] ?? request()->ip(),
                'user_agent' => substr((string) ($payload['user_agent'] ?? request()->userAgent()), 0, 255),
                'idempotency_key' => $idempotencyKey,
                'placed_at' => now(),
            ];

            if (! empty($payload['pos_session_id']) && Schema::hasColumn('orders', 'pos_session_id')) {
                $orderAttributes['pos_session_id'] = (int) $payload['pos_session_id'];
            }

            $order = Order::query()->create($orderAttributes);

            OrderAddress::query()->create([
                ...$billingData,
                'order_id' => $order->id,
                'type' => AddressType::Billing,
            ]);

            OrderAddress::query()->create([
                ...$shippingData,
                'order_id' => $order->id,
                'type' => AddressType::Shipping,
            ]);

            $vendorToSubOrderId = [];
            foreach ($preparedSubOrders as $subPayload) {
                $linePayloads = $subPayload['items'];
                unset($subPayload['items']);

                $subOrder = SubOrder::query()->create([
                    ...$subPayload,
                    'order_id' => $order->id,
                ]);

                $vendorToSubOrderId[$subPayload['vendor_id'] !== null ? (string) $subPayload['vendor_id'] : 'in_house'] = $subOrder->id;

                foreach ($linePayloads as $itemData) {
                    OrderItem::query()->create([
                        ...$itemData,
                        'order_id' => $order->id,
                        'sub_order_id' => $subOrder->id,
                    ]);
                }

                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'sub_order_id' => $subOrder->id,
                    'from_status_id' => null,
                    'to_status_id' => $pendingStatus->id,
                    'user_id' => $user?->id,
                    'note' => __('Order placed'),
                    'customer_notified' => true,
                    'created_at' => now(),
                ]);
            }

            // Deduct stock on placement unless configured for paid-only
            if (! empty($payload['force_reduce_stock']) || (string) $this->settings->get('inventory.reduce_stock_on', 'placed') === 'placed') {
                foreach ($lockedLines as $line) {
                    $stockContext = ['reference' => $order];
                    if (! empty($payload['location_id'])) {
                        $stockContext['location_id'] = (int) $payload['location_id'];
                    }
                    if (! empty($payload['movement_type'])) {
                        $stockContext['movement_type'] = $payload['movement_type'];
                    }

                    $this->stockKeeper->deduct(
                        productId: $line['product_id'],
                        variationId: $line['variation_id'],
                        qty: $line['qty'],
                        vendorId: $line['vendor_id'],
                        context: $stockContext,
                    );
                }
            }

            // Write coupon redemptions and increment used_count
            foreach ($couponRedemptionPlan as $redemption) {
                $subOrderId = $redemption['vendor_id'] !== null
                    ? ($vendorToSubOrderId[(string) $redemption['vendor_id']] ?? null)
                    : null;

                CouponRedemption::query()->create([
                    'coupon_id' => $redemption['coupon']->id,
                    'user_id' => $user?->id,
                    'order_id' => $order->id,
                    'sub_order_id' => $subOrderId,
                    'discount_amount' => $redemption['discount'],
                    'created_at' => now(),
                ]);

                $redemption['coupon']->increment('used_count');
            }

            // Clear cart & attached coupons
            $this->cartService->clear($cart);

            OrderPlaced::dispatch($order);

            return $order->load(['subOrders.items', 'addresses', 'status']);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $lockedLines
     * @return array{line_discounts: array<int, float>, free_shipping_vendor_ids: list<int|null>, redemptions: list<array{coupon: Coupon, discount: float, vendor_id: ?int}>}
     */
    protected function evaluateCouponsLocked(Cart $cart, array $lockedLines, ?User $user): array
    {
        if (! SchemaState::hasTable('cart_coupons') || ! SchemaState::hasTable('coupons')) {
            return ['line_discounts' => [], 'free_shipping_vendor_ids' => [], 'redemptions' => []];
        }

        $cartCoupons = $cart->cartCoupons()->get();
        if ($cartCoupons->isEmpty()) {
            return ['line_discounts' => [], 'free_shipping_vendor_ids' => [], 'redemptions' => []];
        }

        $groupsByVendor = [];
        $subtotal = 0.0;
        foreach ($lockedLines as $line) {
            $key = $line['vendor_id'] !== null ? (string) $line['vendor_id'] : 'in_house';
            if (! isset($groupsByVendor[$key])) {
                $groupsByVendor[$key] = ['vendor_id' => $line['vendor_id'], 'items' => []];
            }
            $groupsByVendor[$key]['items'][] = $line;
            $subtotal = round($subtotal + $line['line_total'], 2);
        }

        $summary = ['groups' => array_values($groupsByVendor), 'subtotal' => $subtotal];
        $lineDiscounts = [];
        $freeVendors = [];
        $redemptions = [];

        foreach ($cartCoupons as $pivot) {
            $coupon = Coupon::query()->lockForUpdate()->find($pivot->coupon_id);
            if ($coupon === null) {
                continue;
            }

            $eval = $this->couponService->validate($coupon->code, $cart, $summary, $user, checkMultiplicity: false);
            foreach ($eval['line_discounts'] as $itemId => $amount) {
                $lineDiscounts[$itemId] = round(($lineDiscounts[$itemId] ?? 0.0) + $amount, 2);
            }

            if ($eval['free_shipping']) {
                foreach ($eval['eligible_lines'] as $eligibleLine) {
                    $freeVendors[] = $eligibleLine['vendor_id'];
                }
            }

            $redemptions[] = [
                'coupon' => $coupon,
                'discount' => $eval['discount'],
                'vendor_id' => $coupon->vendor_id,
            ];
        }

        return [
            'line_discounts' => $lineDiscounts,
            'free_shipping_vendor_ids' => array_values(array_unique($freeVendors, SORT_REGULAR)),
            'redemptions' => $redemptions,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $quotes
     * @return array<string, mixed>
     */
    protected function pickShippingQuote(array $quotes, ?string $requestedCode): array
    {
        if ($quotes === []) {
            return ['code' => 'standard', 'name' => __('Standard'), 'cost' => 0.0, 'is_taxable' => false];
        }

        if ($requestedCode !== null && $requestedCode !== '') {
            foreach ($quotes as $quote) {
                if ((string) ($quote['code'] ?? '') === $requestedCode || (string) ($quote['id'] ?? '') === $requestedCode) {
                    return $quote;
                }
            }

            throw ValidationException::withMessages([
                'shipping_methods' => __('Selected shipping method is invalid for your address.'),
            ]);
        }

        return $quotes[0];
    }

    protected function resolveCommissionRate(Product $product): float
    {
        if ($product->vendor !== null) {
            $subscriptionRate = app(SubscriptionGuard::class)->commissionRateOverride($product->vendor);
            if ($subscriptionRate !== null) {
                return $subscriptionRate;
            }
        }

        if ($product->vendor && $product->vendor->commission_rate !== null) {
            return (float) $product->vendor->commission_rate;
        }

        if ((bool) $this->settings->get('product.category_based_commission', true)) {
            $primaryCat = $product->categories->firstWhere('pivot.is_primary', true)
                ?? $product->categories->first();

            if ($primaryCat !== null && $primaryCat->commission_rate !== null) {
                return (float) $primaryCat->commission_rate;
            }
        }

        return (float) $this->settings->get('vendor.default_commission_rate', 10.0);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function resolveAddressData(array $payload, string $prefix, ?User $user): array
    {
        $addressId = $payload["{$prefix}_address_id"] ?? null;
        if ($addressId !== null && $user !== null) {
            $saved = Address::query()
                ->with(['country:id,name', 'state:id,name', 'city:id,name'])
                ->where('user_id', $user->id)
                ->findOrFail((int) $addressId);

            return [
                'first_name' => $saved->first_name,
                'last_name' => $saved->last_name,
                'company_name' => $saved->company_name,
                'email' => $saved->email ?? $user->email,
                'phone' => $saved->phone,
                'address_1' => $saved->address_1,
                'address_2' => $saved->address_2,
                'country_id' => $saved->country_id,
                'country_name' => $saved->country?->name ?? '',
                'state_id' => $saved->state_id,
                'state_name' => $saved->state?->name,
                'city_id' => $saved->city_id,
                'city_name' => $saved->city?->name ?? $saved->city_name,
                'zip' => $saved->zip,
                'type_of_place' => $saved->type_of_place?->value,
            ];
        }

        $input = (array) ($payload[$prefix] ?? []);
        $countryId = isset($input['country_id']) ? (int) $input['country_id'] : null;
        $stateId = isset($input['state_id']) ? (int) $input['state_id'] : null;
        $cityId = isset($input['city_id']) ? (int) $input['city_id'] : null;

        $country = $countryId ? Country::query()->find($countryId) : null;
        $state = $stateId ? State::query()->find($stateId) : null;
        $city = $cityId ? City::query()->find($cityId) : null;

        return [
            'first_name' => (string) ($input['first_name'] ?? ''),
            'last_name' => $input['last_name'] ?? null,
            'company_name' => $input['company_name'] ?? null,
            'email' => $input['email'] ?? ($payload['email'] ?? $user?->email),
            'phone' => (string) ($input['phone'] ?? ($payload['phone'] ?? '')),
            'address_1' => (string) ($input['address_1'] ?? ''),
            'address_2' => $input['address_2'] ?? null,
            'country_id' => $country?->id,
            'country_name' => $country?->name ?? (string) ($input['country_name'] ?? 'Bangladesh'),
            'state_id' => $state?->id,
            'state_name' => $state?->name ?? ($input['state_name'] ?? null),
            'city_id' => $city?->id,
            'city_name' => $city?->name ?? ($input['city_name'] ?? null),
            'zip' => $input['zip'] ?? null,
            'type_of_place' => $input['type_of_place'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $addressData
     */
    protected function persistUserAddress(User $user, array $addressData): void
    {
        if (empty($addressData['country_id'])) {
            return;
        }

        Address::query()->create([
            'user_id' => $user->id,
            'first_name' => $addressData['first_name'],
            'last_name' => $addressData['last_name'],
            'company_name' => $addressData['company_name'],
            'email' => $addressData['email'],
            'phone' => $addressData['phone'],
            'address_1' => $addressData['address_1'],
            'address_2' => $addressData['address_2'],
            'country_id' => $addressData['country_id'],
            'state_id' => $addressData['state_id'],
            'city_id' => $addressData['city_id'],
            'city_name' => $addressData['city_name'],
            'zip' => $addressData['zip'],
            'type_of_place' => $addressData['type_of_place'],
        ]);
    }

    protected function resolvePendingStatus(): OrderStatus
    {
        return OrderStatus::query()->default()->first()
            ?? OrderStatus::query()->where('type', OrderStatusType::Pending)->first()
            ?? OrderStatus::query()->create([
                'name' => 'Pending Payment',
                'slug' => 'pending',
                'type' => OrderStatusType::Pending,
                'color' => 'warning',
                'sort_order' => 1,
                'is_default' => true,
                'is_system' => true,
            ]);
    }

    protected function generateOrderNumber(): string
    {
        do {
            $candidate = 'ORD-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('number', $candidate)->exists());

        return $candidate;
    }
}
