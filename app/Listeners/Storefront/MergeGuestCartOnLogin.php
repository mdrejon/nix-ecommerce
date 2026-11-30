<?php

namespace App\Listeners\Storefront;

use App\Models\Cart;
use App\Models\User;
use App\Services\Storefront\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Schema;

class MergeGuestCartOnLogin
{
    public function __construct(protected CartService $cartService) {}

    public function handle(Login $event): void
    {
        if (! ($event->user instanceof User) || ! Schema::hasTable('carts')) {
            return;
        }

        if (! request()->hasSession()) {
            return;
        }

        $session = request()->session();
        $sessionId = (string) ($session->get(CartService::GUEST_SESSION_KEY) ?: $session->getId());

        if ($sessionId === '') {
            return;
        }

        $guestCart = Cart::query()->where('session_id', $sessionId)->whereNull('user_id')->first();
        if ($guestCart === null) {
            return;
        }

        $this->cartService->merge($guestCart, $event->user);
        $session->forget(CartService::GUEST_SESSION_KEY);
    }
}
