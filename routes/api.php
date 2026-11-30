<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['api.enabled', 'throttle:api_v1'])
    ->group(function (): void {
        Route::post('/auth/token', [AuthController::class, 'token'])->name('auth.token');

        Route::get('/categories', [CatalogController::class, 'categories'])->name('categories.index');
        Route::get('/products', [CatalogController::class, 'products'])->name('products.index');
        Route::get('/products/{slug}', [CatalogController::class, 'showProduct'])->name('products.show');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::delete('/auth/token', [AuthController::class, 'revoke'])->name('auth.revoke');

            Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
            Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
            Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
            Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');

            Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{number}', [OrderController::class, 'show'])->name('orders.show');

            Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile.show');
            Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
            Route::get('/account/addresses', [AccountController::class, 'addresses'])->name('account.addresses.index');
            Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
            Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
            Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
        });
    });
