<?php

namespace App\Services\Storefront;

use App\Contracts\PriceResolver;
use App\Enums\BackorderPolicy;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Enums\VendorStatus;
use App\Http\Resources\Storefront\ProductCardResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Services\Marketing\CouponService;
use App\Support\SchemaState;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const GUEST_SESSION_KEY = 'guest_cart_session_id';

    public function __construct(protected SettingsRepository $settings) {}

    public function current(?Request $request = null, bool $createIfMissing = false): ?Cart
    {
        if (! SchemaState::hasTable('carts') || ! SchemaState::hasTable('cart_items')) {
            return null;
        }

        $req = $request ?? request();
        $user = $req->user();
        $currency = (string) $this->settings->get('general.default_currency', 'BDT');

        if ($user instanceof User) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
            if ($cart === null && $createIfMissing) {
                $cart = Cart::query()->create([
                    'user_id' => $user->id,
                    'currency' => $currency,
                    'last_activity_at' => now(),
                ]);
            }

            return $cart;
        }

        if (! $req->hasSession()) {
            return null;
        }

        $sessionId = (string) ($req->session()->get(self::GUEST_SESSION_KEY) ?: $req->session()->getId());
        if ($sessionId === '') {
            return null;
        }

        $cart = Cart::query()->where('session_id', $sessionId)->first();
        if ($cart === null && $createIfMissing) {
            $cart = Cart::query()->create([
                'session_id' => $sessionId,
                'currency' => $currency,
                'last_activity_at' => now(),
            ]);
            $req->session()->put(self::GUEST_SESSION_KEY, $sessionId);
        }

        return $cart;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function add(
        Product $product,
        ?ProductVariation $variation = null,
        int $qty = 1,
        array $options = [],
        ?Cart $cart = null,
    ): CartItem {
        $this->assertPurchasableProduct($product);

        if ($product->type === ProductType::Variable) {
            if ($variation === null || (int) $variation->product_id !== (int) $product->id || ! $variation->is_active) {
                throw ValidationException::withMessages([
                    'variation_id' => __('Please select a valid product variation.'),
                ]);
            }
        } else {
            $variation = null;
        }

        $targetCart = $cart ?? $this->current(createIfMissing: true);
        if ($targetCart === null) {
            throw ValidationException::withMessages([
                'cart' => __('Unable to initialize shopping cart.'),
            ]);
        }

        return DB::transaction(function () use ($targetCart, $product, $variation, $qty, $options): CartItem {
            $existing = CartItem::query()
                ->where('cart_id', $targetCart->id)
                ->where('product_id', $product->id)
                ->where('variation_id', $variation?->id)
                ->first();

            $requestedQty = ($existing?->qty ?? 0) + max(1, $qty);
            $this->assertValidQuantity($product, $variation, $requestedQty);

            if ($existing !== null) {
                $existing->update([
                    'qty' => $requestedQty,
                    'options' => $options !== [] ? $options : $existing->options,
                ]);
                $item = $existing;
            } else {
                $item = CartItem::query()->create([
                    'cart_id' => $targetCart->id,
                    'product_id' => $product->id,
                    'variation_id' => $variation?->id,
                    'vendor_id' => $product->vendor_id,
                    'qty' => $requestedQty,
                    'options' => $options !== [] ? $options : null,
                ]);
            }

            $targetCart->update(['last_activity_at' => now()]);

            return $item->fresh(['product', 'variation', 'vendor']);
        });
    }

    public function update(CartItem $item, int $qty): CartItem
    {
        $item->loadMissing(['product.vendor', 'variation', 'cart']);
        $product = $item->product;

        if ($product === null) {
            throw ValidationException::withMessages([
                'qty' => __('This product is no longer available.'),
            ]);
        }

        $this->assertPurchasableProduct($product);
        $this->assertValidQuantity($product, $item->variation, $qty);

        $item->update(['qty' => $qty]);
        $item->cart?->update(['last_activity_at' => now()]);

        return $item->fresh(['product', 'variation', 'vendor']);
    }

    public function remove(CartItem $item): void
    {
        $cart = $item->cart;
        $item->delete();
        $cart?->update(['last_activity_at' => now()]);
    }

    public function clear(?Cart $cart = null): void
    {
        $targetCart = $cart ?? $this->current();
        if ($targetCart === null) {
            return;
        }

        DB::transaction(function () use ($targetCart): void {
            $targetCart->items()->delete();
            if (SchemaState::hasTable('cart_coupons')) {
                DB::table('cart_coupons')->where('cart_id', $targetCart->id)->delete();
            }
            $targetCart->update(['last_activity_at' => now()]);
        });
    }

    public function merge(Cart $guestCart, User $user): Cart
    {
        return DB::transaction(function () use ($guestCart, $user): Cart {
            $userCart = Cart::query()->where('user_id', $user->id)->first();
            if ($userCart === null) {
                $userCart = Cart::query()->create([
                    'user_id' => $user->id,
                    'currency' => $guestCart->currency ?: (string) $this->settings->get('general.default_currency', 'BDT'),
                    'last_activity_at' => now(),
                ]);
            }

            if ((int) $guestCart->id === (int) $userCart->id) {
                return $userCart;
            }

            $guestItems = $guestCart->items()->with(['product.vendor', 'variation'])->get();

            foreach ($guestItems as $guestItem) {
                $product = $guestItem->product;
                if ($product === null || ! $this->isProductPublished($product)) {
                    continue;
                }

                $variation = $guestItem->variation;
                if ($product->type === ProductType::Variable && ($variation === null || ! $variation->is_active)) {
                    continue;
                }

                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $product->id)
                    ->where('variation_id', $variation?->id)
                    ->first();

                $combined = ($existing?->qty ?? 0) + $guestItem->qty;
                $maxAllowed = $this->resolveMaxOrderQty($product, $variation);
                if ($maxAllowed !== null) {
                    $combined = min($combined, $maxAllowed);
                }

                if ($combined <= 0) {
                    continue;
                }

                if ($existing !== null) {
                    $existing->update([
                        'qty' => $combined,
                        'options' => $existing->options ?? $guestItem->options,
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $userCart->id,
                        'product_id' => $product->id,
                        'variation_id' => $variation?->id,
                        'vendor_id' => $product->vendor_id,
                        'qty' => $combined,
                        'options' => $guestItem->options,
                    ]);
                }
            }

            $guestCart->delete();
            $userCart->update(['last_activity_at' => now()]);

            return $userCart->fresh('items');
        });
    }

    /**
     * Recalculate every cart line against current catalog price and stock,
     * grouped by vendor for storefront display, shipping, and sub-orders.
     *
     * @return array<string, mixed>
     */
    public function summary(?Cart $cart = null, ?Request $request = null): array
    {
        $req = $request ?? request();
        $targetCart = $cart ?? $this->current($req);

        if ($targetCart === null) {
            return [
                'groups' => [],
                'subtotal' => 0.0,
                'discount' => 0.0,
                'coupons' => [],
                'count' => 0,
            ];
        }

        $items = $targetCart->items()
            ->with([
                'product.thumbnail:id,disk,directory,filename,conversions',
                'product.media:id,disk,directory,filename,conversions',
                'product.vendor:id,name,slug,status,deleted_at',
                'variation.attributeValues.attribute',
                'vendor:id,name,slug,status,deleted_at',
            ])
            ->get();

        $groupsByVendor = [];
        $totalSubtotal = 0.0;
        $totalCount = 0;

        foreach ($items as $item) {
            $product = $item->product;
            $variation = $item->variation;

            [$isAvailable, $message, $maxQty] = $this->evaluateAvailability($product, $variation, $item->qty);

            $unitPrice = 0.0;
            if ($product !== null) {
                $unitPrice = app(PriceResolver::class)->resolveUnitPrice($product, $variation, (int) $item->qty, $req?->user() ?? $targetCart->user);
            }

            $lineTotal = round($unitPrice * $item->qty, 2);
            $vendor = $product?->vendor ?? $item->vendor;
            $vendorKey = $vendor?->id ? (string) $vendor->id : 'in_house';

            if (! isset($groupsByVendor[$vendorKey])) {
                $groupsByVendor[$vendorKey] = [
                    'vendor_id' => $vendor?->id,
                    'vendor' => $vendor ? [
                        'id' => $vendor->id,
                        'name' => $vendor->name,
                        'slug' => $vendor->slug,
                    ] : null,
                    'items' => [],
                    'subtotal' => 0.0,
                ];
            }

            $variationLabel = null;
            if ($variation !== null && $variation->relationLoaded('attributeValues')) {
                $variationLabel = $variation->attributeValues
                    ->map(fn ($av): string => ($av->attribute?->name ? $av->attribute->name.': ' : '').$av->value)
                    ->implode(' / ');
            }

            $groupsByVendor[$vendorKey]['items'][] = [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'variation_id' => $item->variation_id,
                'product' => $product ? (new ProductCardResource($product))->resolve($req) : null,
                'variation_label' => $variationLabel ?: null,
                'qty' => $item->qty,
                'options' => $item->options ?? [],
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'max_qty' => $maxQty,
                'is_available' => $isAvailable,
                'message' => $message,
            ];

            if ($isAvailable) {
                $groupsByVendor[$vendorKey]['subtotal'] = round($groupsByVendor[$vendorKey]['subtotal'] + $lineTotal, 2);
                $totalSubtotal = round($totalSubtotal + $lineTotal, 2);
            }

            $totalCount += $item->qty;
        }

        $summary = [
            'groups' => array_values($groupsByVendor),
            'subtotal' => $totalSubtotal,
            'discount' => 0.0,
            'coupons' => [],
            'free_shipping_vendor_ids' => [],
            'count' => $totalCount,
        ];

        if (SchemaState::hasTable('cart_coupons') && SchemaState::hasTable('coupons')) {
            return app(CouponService::class)->evaluateCartSummary($targetCart, $summary, $req->user());
        }

        return $summary;
    }

    protected function isProductPublished(Product $product): bool
    {
        if ($product->trashed() || $product->status !== ProductStatus::Published) {
            return false;
        }

        $now = now();
        if ($product->available_from !== null && $product->available_from->isAfter($now)) {
            return false;
        }
        if ($product->available_to !== null && $product->available_to->isBefore($now)) {
            return false;
        }

        if ($product->vendor_id !== null) {
            $vendor = $product->relationLoaded('vendor') ? $product->vendor : $product->vendor()->first();
            if ($vendor === null || $vendor->trashed() || $vendor->status !== VendorStatus::Active) {
                return false;
            }
        }

        return true;
    }

    protected function assertPurchasableProduct(Product $product): void
    {
        if (! $this->isProductPublished($product)) {
            throw ValidationException::withMessages([
                'product_id' => __('This product is not currently available for purchase.'),
            ]);
        }

        if ($product->type === ProductType::External) {
            throw ValidationException::withMessages([
                'product_id' => __('External products cannot be added to cart.'),
            ]);
        }
    }

    protected function resolveMaxOrderQty(Product $product, ?ProductVariation $variation): ?int
    {
        $limits = [];

        if ($product->sold_individually) {
            $limits[] = 1;
        } elseif ($product->max_order_qty !== null && $product->max_order_qty > 0) {
            $limits[] = (int) $product->max_order_qty;
        }

        $stockManaged = $variation !== null ? true : (bool) $product->manage_stock;
        $allowBackorder = $product->backorders !== BackorderPolicy::No;

        if ($stockManaged && ! $allowBackorder) {
            $stockStatus = $variation !== null ? $variation->stock_status : $product->stock_status;
            $stockQty = $variation !== null ? (int) $variation->stock_qty : (int) $product->stock_qty;

            if ($stockStatus === StockStatus::OutOfStock || $stockQty <= 0) {
                return 0;
            }

            $limits[] = $stockQty;
        }

        return $limits === [] ? null : min($limits);
    }

    protected function assertValidQuantity(Product $product, ?ProductVariation $variation, int $qty): void
    {
        $minQty = max(1, (int) ($product->min_order_qty ?: 1));
        if ($qty < $minQty) {
            throw ValidationException::withMessages([
                'qty' => __('Minimum order quantity for this product is :qty.', ['qty' => $minQty]),
            ]);
        }

        $maxAllowed = $this->resolveMaxOrderQty($product, $variation);
        if ($maxAllowed === 0) {
            throw ValidationException::withMessages([
                'qty' => __('This product is currently out of stock.'),
            ]);
        }

        if ($maxAllowed !== null && $qty > $maxAllowed) {
            throw ValidationException::withMessages([
                'qty' => __('Only :qty units available for this product.', ['qty' => $maxAllowed]),
            ]);
        }
    }

    /**
     * @return array{0: bool, 1: ?string, 2: ?int}
     */
    protected function evaluateAvailability(?Product $product, ?ProductVariation $variation, int $qty): array
    {
        if ($product === null || ! $this->isProductPublished($product)) {
            return [false, __('Product is no longer available.'), 0];
        }

        if ($product->type === ProductType::Variable && ($variation === null || ! $variation->is_active)) {
            return [false, __('Selected variation is no longer available.'), 0];
        }

        $maxQty = $this->resolveMaxOrderQty($product, $variation);
        if ($maxQty === 0) {
            return [false, __('Out of stock.'), 0];
        }

        if ($maxQty !== null && $qty > $maxQty) {
            return [false, __('Only :qty left in stock.', ['qty' => $maxQty]), $maxQty];
        }

        $minQty = max(1, (int) ($product->min_order_qty ?: 1));
        if ($qty < $minQty) {
            return [false, __('Minimum order quantity is :qty.', ['qty' => $minQty]), $maxQty];
        }

        return [true, null, $maxQty];
    }
}
