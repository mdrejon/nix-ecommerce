<?php

use App\Http\Controllers\Admin\Access\ImpersonationController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CartCouponController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CompareController;
use App\Http\Controllers\Storefront\CouponController;
use App\Http\Controllers\Storefront\CurrencySwitchController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\LocaleSwitchController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\PaymentController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ProductReviewController;
use App\Http\Controllers\Storefront\ProductSearchController;
use App\Http\Controllers\Storefront\ShippingQuoteController;
use App\Http\Controllers\Storefront\ShopController;
use App\Http\Controllers\Storefront\SitemapController;
use App\Http\Controllers\Storefront\SubscriberController;
use App\Http\Controllers\Storefront\TrackOrderController;
use App\Http\Controllers\Storefront\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/page/{slug}', PageController::class)->name('pages.show');
Route::get('/categories', CategoryController::class)->name('categories.index');
Route::get('/search-products', [ProductSearchController::class, 'index'])->name('search.products');
Route::get('/search-products/{legacy}', [ProductSearchController::class, 'redirectLegacy'])
    ->where('legacy', '.*')
    ->name('search.products.legacy');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/products/{slug}/reviews', ProductReviewController::class)->name('products.reviews');
Route::get('/ajax/products/{slug}/quick-view', [ProductController::class, 'quickView'])->name('ajax.products.quick-view');
Route::get('/ajax/compare', [ProductController::class, 'compareData'])->name('ajax.compare');
Route::get('/shop/profile-{slug}', [ShopController::class, 'redirectLegacyProfile'])->name('shop.profile.legacy');
Route::get('/shop/{slug}/profile', [ShopController::class, 'profile'])->name('shop.profile');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');

// Cart, Wishlist & Compare (B-24)
Route::get('/carts', [CartController::class, 'index'])->name('cart.index');
Route::get('/ajax/cart', [CartController::class, 'drawer'])->name('ajax.cart');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
Route::post('/cart/coupons', [CartCouponController::class, 'store'])->name('cart.coupons.store');
Route::delete('/cart/coupons/{code}', [CartCouponController::class, 'destroy'])->name('cart.coupons.destroy');
Route::post('/checkout/shipping-quote', ShippingQuoteController::class)->name('checkout.shipping-quote');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/checkout/success/{number}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::match(['get', 'post'], '/payment/{gateway}/callback', [PaymentController::class, 'callback'])->name('payment.callback');
Route::post('/payment/{gateway}/webhook', [PaymentController::class, 'webhook'])->name('payment.webhook');
Route::get('/payment/{order:number}/retry', [PaymentController::class, 'retry'])->name('payment.retry');
Route::get('/track-order', TrackOrderController::class)->name('track-order');
Route::get('/coupon', CouponController::class)->name('coupons.index');

Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])
    ->middleware('auth')
    ->name('wishlist.toggle');

Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
Route::post('/compare/{product}', [CompareController::class, 'toggle'])->name('compare.toggle');
Route::delete('/compare', [CompareController::class, 'clear'])->name('compare.clear');

Route::post('/currency/{code}', CurrencySwitchController::class)->name('currency.switch');
Route::post('/locale/{code}', LocaleSwitchController::class)->name('locale.switch');
Route::post('/subscribe', [SubscriberController::class, 'store'])->name('subscribe');
Route::get('/unsubscribe/{token}', [SubscriberController::class, 'unsubscribe'])->name('unsubscribe');
Route::post('/impersonate/leave', [ImpersonationController::class, 'leave'])
    ->middleware('auth')
    ->name('impersonate.leave');
