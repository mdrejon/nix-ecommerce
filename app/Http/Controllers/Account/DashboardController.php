<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatusType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Account\AddressResource;
use App\Http\Resources\Orders\OrderResource;
use App\Models\Address;
use App\Models\Order;
use App\Models\Review;
use App\Models\Wishlist;
use App\Services\Finance\WalletService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(protected WalletService $wallets) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $ordersCount = Order::query()->where('user_id', $user->id)->count();
        $pendingOrdersCount = Order::query()
            ->where('user_id', $user->id)
            ->whereHas('status', fn ($q) => $q->whereIn('type', [
                OrderStatusType::Pending->value,
                OrderStatusType::Processing->value,
                OrderStatusType::OnHold->value,
                OrderStatusType::Shipped->value,
            ]))
            ->count();

        $wishlistCount = Wishlist::query()->where('user_id', $user->id)->count();
        $reviewsCount = Review::query()->where('user_id', $user->id)->count();

        $recentOrders = Order::query()
            ->where('user_id', $user->id)
            ->with(['status', 'subOrders.status', 'subOrders.items'])
            ->latest('id')
            ->limit(5)
            ->get();

        $defaultShipping = Address::query()
            ->where('user_id', $user->id)
            ->where('is_default_shipping', true)
            ->with(['country:id,name', 'state:id,name', 'city:id,name'])
            ->first();

        $defaultBilling = Address::query()
            ->where('user_id', $user->id)
            ->where('is_default_billing', true)
            ->with(['country:id,name', 'state:id,name', 'city:id,name'])
            ->first();

        $wallet = $this->wallets->walletFor($user);

        return Inertia::render('Storefront/Account/Index', [
            'counts' => [
                'orders' => $ordersCount,
                'pending_orders' => $pendingOrdersCount,
                'wishlist' => $wishlistCount,
                'reviews' => $reviewsCount,
                'unread_notifications' => $user->unreadNotifications()->count(),
            ],
            'recent_orders' => OrderResource::collection($recentOrders)->resolve($request),
            'default_shipping_address' => $defaultShipping ? AddressResource::make($defaultShipping)->resolve($request) : null,
            'default_billing_address' => $defaultBilling ? AddressResource::make($defaultBilling)->resolve($request) : null,
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'currency' => $wallet->currency,
            ],
        ]);
    }
}
