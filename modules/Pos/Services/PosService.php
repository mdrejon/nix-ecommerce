<?php

namespace Modules\Pos\Services;

use App\Enums\OrderChannel;
use App\Enums\OrderStatusType;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\StockMovementType;
use App\Enums\UserStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use App\Models\VendorCustomer;
use App\Services\Sales\CheckoutService;
use App\Services\Sales\OrderService;
use App\Support\Settings\SettingsRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\GeoLocale\Models\Country;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\ProductStock;
use Modules\Pos\Models\PosSession;

class PosService
{
    public function __construct(
        protected CheckoutService $checkout,
        protected OrderService $orders,
        protected SettingsRepository $settings,
    ) {}

    public function activeSession(User $staff, ?int $vendorId = null): ?PosSession
    {
        return PosSession::query()
            ->with(['location', 'user:id,name'])
            ->where('user_id', $staff->id)
            ->when($vendorId === null, fn (Builder $q) => $q->whereNull('vendor_id'), fn (Builder $q) => $q->where('vendor_id', $vendorId))
            ->whereNull('closed_at')
            ->latest('id')
            ->first();
    }

    public function openSession(User $staff, int $locationId, float $openingCash = 0.0, ?int $vendorId = null, ?string $note = null): PosSession
    {
        return DB::transaction(function () use ($staff, $locationId, $openingCash, $vendorId, $note): PosSession {
            $existing = PosSession::query()
                ->where('user_id', $staff->id)
                ->when($vendorId === null, fn (Builder $q) => $q->whereNull('vendor_id'), fn (Builder $q) => $q->where('vendor_id', $vendorId))
                ->whereNull('closed_at')
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'session' => __('You already have an open POS session.'),
                ]);
            }

            $location = InventoryLocation::query()
                ->when($vendorId === null, fn (Builder $q) => $q->whereNull('vendor_id'), fn (Builder $q) => $q->where('vendor_id', $vendorId))
                ->where('is_active', true)
                ->findOrFail($locationId);

            return PosSession::query()->create([
                'user_id' => $staff->id,
                'vendor_id' => $vendorId,
                'location_id' => $location->id,
                'opened_at' => now(),
                'opening_cash' => round($openingCash, 2),
                'note' => $note,
            ])->fresh(['location', 'user:id,name']);
        });
    }

    public function closeSession(PosSession $session, float $closingCash, ?string $note = null): PosSession
    {
        return DB::transaction(function () use ($session, $closingCash, $note): PosSession {
            $locked = PosSession::query()->where('id', $session->id)->lockForUpdate()->firstOrFail();

            if ($locked->closed_at !== null) {
                throw ValidationException::withMessages([
                    'session' => __('This POS session is already closed.'),
                ]);
            }

            $cashSales = (float) Order::query()
                ->where('pos_session_id', $locked->id)
                ->where('payment_method', 'cash')
                ->where('payment_status', PaymentStatus::Paid->value)
                ->sum('grand_total');

            $expectedCash = round((float) $locked->opening_cash + $cashSales, 2);

            $locked->forceFill([
                'closed_at' => now(),
                'closing_cash' => round($closingCash, 2),
                'expected_cash' => $expectedCash,
                'note' => $note ?? $locked->note,
            ])->save();

            return $locked->fresh(['location', 'user:id,name']);
        });
    }

    /**
     * Search active products / variations by name, SKU, or barcode with location stock.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function searchProducts(?string $search = null, ?string $barcode = null, ?int $locationId = null, ?int $vendorId = null): Collection
    {
        $search = trim((string) $search);
        $barcode = trim((string) $barcode);

        $products = Product::query()
            ->with(['variations', 'thumbnail:id,disk,directory,filename,conversions'])
            ->where('status', ProductStatus::Published->value)
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId), fn (Builder $q) => $q->whereNull('vendor_id'))
            ->when($barcode !== '', function (Builder $q) use ($barcode): void {
                $q->where(function (Builder $sub) use ($barcode): void {
                    $sub->where('barcode', $barcode)
                        ->orWhere('sku', $barcode)
                        ->orWhereHas('variations', fn (Builder $vq) => $vq->where('barcode', $barcode)->orWhere('sku', $barcode));
                });
            })
            ->when($barcode === '' && $search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(30)
            ->get();

        $stockByKey = [];
        if ($locationId !== null && $products->isNotEmpty()) {
            $stocks = ProductStock::query()
                ->where('location_id', $locationId)
                ->whereIn('product_id', $products->pluck('id')->all())
                ->get();

            foreach ($stocks as $stock) {
                $key = $stock->product_id.'-'.($stock->variation_id ?? '0');
                $stockByKey[$key] = (int) $stock->qty;
            }
        }

        return $products->map(function (Product $product) use ($stockByKey, $locationId): array {
            $locationQty = $locationId !== null
                ? ($stockByKey[$product->id.'-0'] ?? 0)
                : (int) $product->stock_qty;

            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'type' => $product->type->value,
                'price' => $product->effective_price,
                'stock_qty' => $locationQty,
                'thumbnail_url' => $product->thumbnail?->url,
                'variations' => $product->variations->where('is_active', true)->map(fn (ProductVariation $v): array => [
                    'id' => $v->id,
                    'sku' => $v->sku,
                    'barcode' => $v->barcode,
                    'price' => $v->effective_price,
                    'stock_qty' => $locationId !== null ? ($stockByKey[$product->id.'-'.$v->id] ?? 0) : (int) $v->stock_qty,
                ])->values()->all(),
            ];
        })->values();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCustomer(array $data, ?int $vendorId = null): User
    {
        return DB::transaction(function () use ($data, $vendorId): User {
            $email = ! empty($data['email'])
                ? strtolower((string) $data['email'])
                : 'pos-'.Str::lower(Str::random(8)).'@pos.local';

            $user = User::query()->create([
                'name' => (string) $data['name'],
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'status' => UserStatus::Active,
                'password' => Hash::make(Str::random(16)),
            ]);
            $user->assignRole('customer');

            if ($vendorId !== null) {
                VendorCustomer::attachOnOrder($vendorId, (int) $user->id);
            }

            return $user;
        });
    }

    /**
     * Create a POS order using CheckoutService with channel=pos, no shipping, and session location stock.
     *
     * @param  array<string, mixed>  $payload
     */
    public function checkout(PosSession $session, User $staff, array $payload): Order
    {
        if ($session->closed_at !== null) {
            throw ValidationException::withMessages([
                'session' => __('POS session is closed. Open a new session first.'),
            ]);
        }

        $itemsInput = (array) ($payload['items'] ?? []);
        if ($itemsInput === []) {
            throw ValidationException::withMessages([
                'items' => __('POS cart is empty.'),
            ]);
        }

        $customer = ! empty($payload['customer_id'])
            ? User::query()->findOrFail((int) $payload['customer_id'])
            : null;

        $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
        $discount = round((float) ($payload['discount'] ?? 0), 2);
        $currency = (string) $this->settings->get('general.default_currency', 'BDT');
        $countryId = (int) ($payload['country_id'] ?? Country::query()->value('id') ?? 1);

        $tempCart = Cart::query()->create([
            'user_id' => $customer?->id,
            'session_id' => 'pos-'.Str::uuid(),
            'currency' => $currency,
            'last_activity_at' => now(),
        ]);

        try {
            foreach ($itemsInput as $idx => $row) {
                $product = Product::query()->findOrFail((int) $row['product_id']);
                if ((int) ($product->vendor_id ?? 0) !== (int) ($session->vendor_id ?? 0)) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.product_id" => __('Product does not belong to this POS location owner.'),
                    ]);
                }

                $variation = ! empty($row['variation_id'])
                    ? ProductVariation::query()->where('product_id', $product->id)->findOrFail((int) $row['variation_id'])
                    : null;

                $unitPrice = $variation !== null ? $variation->effective_price : $product->effective_price;

                CartItem::query()->create([
                    'cart_id' => $tempCart->id,
                    'product_id' => $product->id,
                    'variation_id' => $variation?->id,
                    'vendor_id' => $product->vendor_id,
                    'qty' => max(1, (int) $row['qty']),
                    'unit_price' => $unitPrice,
                ]);
            }

            $customerName = $customer?->name ?? (string) ($payload['customer_name'] ?? 'Walk-in Customer');
            $nameParts = explode(' ', trim($customerName), 2);

            $order = $this->checkout->place([
                'idempotency_key' => $payload['idempotency_key'] ?? (string) Str::uuid(),
                'channel' => OrderChannel::Pos->value,
                'pos_session_id' => $session->id,
                'skip_shipping' => true,
                'location_id' => $session->location_id,
                'movement_type' => StockMovementType::PosSale,
                'force_reduce_stock' => true,
                'payment_method' => $paymentMethod,
                'pos_discount' => $discount,
                'note' => $payload['note'] ?? __('POS sale'),
                'same_as_billing' => true,
                'billing' => [
                    'first_name' => $nameParts[0] ?: 'Walk-in',
                    'last_name' => $nameParts[1] ?? 'Customer',
                    'email' => $customer?->email ?? 'walkin@pos.local',
                    'phone' => $customer?->phone ?? ($payload['customer_phone'] ?? '0000000000'),
                    'address_1' => 'POS Counter - '.$session->location?->name,
                    'country_id' => $countryId,
                ],
            ], $tempCart, $customer);

            $this->orders->markPaid($order, $staff);

            $processingStatus = OrderStatus::query()->where('type', OrderStatusType::Processing->value)->first();
            $completedStatus = OrderStatus::query()->where('type', OrderStatusType::Completed->value)->first();

            if ($processingStatus !== null) {
                $this->orders->changeOrderStatus($order, $processingStatus, $staff, __('POS order processing'), false);
            }
            if ($completedStatus !== null) {
                $this->orders->changeOrderStatus($order->fresh(), $completedStatus, $staff, __('POS order completed'), false);
            }

            return $order->fresh(['subOrders.items', 'items', 'status', 'payments']);
        } finally {
            $tempCart->delete();
        }
    }
}
