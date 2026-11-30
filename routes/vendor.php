<?php

use App\Http\Controllers\Admin\Catalog\BrandController;
use App\Http\Controllers\Admin\Catalog\ProductController;
use App\Http\Controllers\Admin\Catalog\ProductVariationController;
use App\Http\Controllers\Catalog\BarcodeController;
use App\Http\Controllers\Catalog\DataTransferController;
use App\Http\Controllers\Panel\NotificationController as PanelNotificationController;
use App\Http\Controllers\Vendor\ActivityController;
use App\Http\Controllers\Vendor\CouponController as VendorCouponController;
use App\Http\Controllers\Vendor\CustomerController as VendorCustomerController;
use App\Http\Controllers\Vendor\Dashboard\DashboardController;
use App\Http\Controllers\Vendor\OrderController as VendorOrderController;
use App\Http\Controllers\Vendor\ProductController as VendorProductController;
use App\Http\Controllers\Vendor\ProfileController as VendorProfileController;
use App\Http\Controllers\Vendor\ReviewController as VendorReviewController;
use App\Http\Controllers\Vendor\StaffController;
use App\Http\Controllers\Vendor\TransactionController as VendorTransactionController;
use App\Http\Controllers\Vendor\WithdrawalController as VendorWithdrawalController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('vendor.dashboard'))->name('index');
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::put('/dashboard/layout', [DashboardController::class, 'updateLayout'])->name('dashboard.layout.update');
Route::post('/dashboard/widget/forget-cache', [DashboardController::class, 'forgetCache'])->name('dashboard.forget-cache');
Route::get('/ajax/brands', [BrandController::class, 'search'])->name('ajax.brands');
Route::get('/ajax/products', [ProductController::class, 'search'])->name('ajax.products');
Route::post('/ajax/products/variations/generate', [ProductVariationController::class, 'generate'])->name('ajax.products.variations.generate');

// Vendor Customers (B-19)
Route::prefix('customer')->name('customers.')->group(function (): void {
    Route::get('/', [VendorCustomerController::class, 'index'])->name('index');
    Route::get('/create', [VendorCustomerController::class, 'create'])->name('create');
    Route::post('/', [VendorCustomerController::class, 'store'])->name('store');
    Route::get('/edit/{customer}', [VendorCustomerController::class, 'edit'])->name('edit');
    Route::put('/{customer}', [VendorCustomerController::class, 'update'])->name('update');
});

// Vendor Profile, Staff & Activity (B-20)
Route::get('/profile', [VendorProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [VendorProfileController::class, 'update'])->name('profile.update');
Route::put('/profile/password', [VendorProfileController::class, 'updatePassword'])->name('profile.password');
Route::post('/profile/contact', [VendorProfileController::class, 'updateContact'])->name('profile.contact');

Route::prefix('staff')->name('staff.')->group(function (): void {
    Route::get('/', [StaffController::class, 'index'])->name('index');
    Route::post('/', [StaffController::class, 'store'])->name('store');
    Route::put('/{user}', [StaffController::class, 'update'])->name('update');
    Route::delete('/{user}', [StaffController::class, 'destroy'])->name('destroy');
});

Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');

// Vendor Products (B-16)
Route::get('/products', [VendorProductController::class, 'index'])->name('products.index');
Route::get('/product/create', [VendorProductController::class, 'create'])->name('products.create');
Route::post('/products', [VendorProductController::class, 'store'])->name('products.store');
Route::get('/product/edit/{product:code}', [VendorProductController::class, 'edit'])->name('products.edit');
Route::get('/product/duplicate/{product:code}', [VendorProductController::class, 'duplicate'])->name('products.duplicate');
Route::put('/products/{product:code}', [VendorProductController::class, 'update'])->name('products.update');
Route::delete('/products/{product:code}', [VendorProductController::class, 'destroy'])->name('products.destroy');

// Vendor Import/Export & Barcode (B-17)
Route::get('/import/products', [DataTransferController::class, 'showImport'])->name('products.import');
Route::post('/import/products', [DataTransferController::class, 'storeImport'])->name('products.import.store');
Route::get('/import/products/sample', [DataTransferController::class, 'downloadSample'])->name('products.import.sample');
Route::get('/export/products', [DataTransferController::class, 'showExport'])->name('products.export');
Route::post('/export/products', [DataTransferController::class, 'storeExport'])->name('products.export.store');
Route::get('/exports/{transfer}/download', [DataTransferController::class, 'downloadExport'])->name('exports.download');
Route::get('/barcode/product', [BarcodeController::class, 'product'])->name('barcode.product');

// Vendor Coupons (B-25)
Route::get('/coupons', [VendorCouponController::class, 'index'])->name('coupons.index');
Route::get('/coupon/create', [VendorCouponController::class, 'create'])->name('coupons.create');
Route::post('/coupons', [VendorCouponController::class, 'store'])->name('coupons.store');
Route::get('/coupon/edit/{coupon}', [VendorCouponController::class, 'edit'])->name('coupons.edit');
Route::put('/coupons/{coupon}', [VendorCouponController::class, 'update'])->name('coupons.update');
Route::delete('/coupons/{coupon}', [VendorCouponController::class, 'destroy'])->name('coupons.destroy');

// Vendor Orders (B-30)
Route::get('/orders', [VendorOrderController::class, 'index'])->name('orders.index');
Route::get('/orders/view/{number}', [VendorOrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{number}/status', [VendorOrderController::class, 'updateStatus'])->name('orders.status');
Route::post('/orders/{number}/shipments', [VendorOrderController::class, 'storeShipment'])->name('orders.shipments.store');
Route::post('/orders/{number}/notes', [VendorOrderController::class, 'addNote'])->name('orders.notes.store');
Route::get('/orders/{number}/invoice', [VendorOrderController::class, 'invoice'])->name('orders.invoice');

// Vendor Finance: Transactions & Withdrawals (B-31)
Route::get('/transactions', [VendorTransactionController::class, 'index'])->name('transactions.index');
Route::get('/withdrawals', [VendorWithdrawalController::class, 'index'])->name('withdrawals.index');
Route::get('/withdraw/money', [VendorWithdrawalController::class, 'create'])->name('withdraw.money');
Route::post('/withdrawals', [VendorWithdrawalController::class, 'store'])->name('withdrawals.store');
Route::get('/withdrawal/setting', [VendorWithdrawalController::class, 'settings'])->name('withdrawal.setting');
Route::post('/withdrawal/methods', [VendorWithdrawalController::class, 'storeMethod'])->name('withdrawal.methods.store');
Route::delete('/withdrawal/methods/{method}', [VendorWithdrawalController::class, 'destroyMethod'])->name('withdrawal.methods.destroy');

// Vendor Reviews (B-32)
Route::get('/reviews', [VendorReviewController::class, 'index'])->name('reviews.index');
Route::get('/reviews/view/{review}', [VendorReviewController::class, 'show'])->name('reviews.show');
Route::post('/reviews/{review}/reply', [VendorReviewController::class, 'reply'])->name('reviews.reply');

// Vendor Notifications (B-34)
Route::get('/notifications', [PanelNotificationController::class, 'index'])->name('notifications.index');
Route::get('/ajax/notifications', [PanelNotificationController::class, 'ajaxList'])->name('ajax.notifications');
Route::post('/notifications/mark-as-read', [PanelNotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
