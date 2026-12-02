<?php

use App\Http\Controllers\Admin\Access\ActivityLogController;
use App\Http\Controllers\Admin\Access\ImpersonationController;
use App\Http\Controllers\Admin\Access\RoleController;
use App\Http\Controllers\Admin\Access\UserController;
use App\Http\Controllers\Admin\Access\UserLedgerController;
use App\Http\Controllers\Admin\Catalog\AttributeController;
use App\Http\Controllers\Admin\Catalog\BrandController;
use App\Http\Controllers\Admin\Catalog\CategoryController;
use App\Http\Controllers\Admin\Catalog\CustomFieldController;
use App\Http\Controllers\Admin\Catalog\ProductController;
use App\Http\Controllers\Admin\Catalog\ProductVariationController;
use App\Http\Controllers\Admin\Catalog\UnitController;
use App\Http\Controllers\Admin\Customers\CustomerController;
use App\Http\Controllers\Admin\Dashboard\DashboardController;
use App\Http\Controllers\Admin\Finance\PaymentGatewayController;
use App\Http\Controllers\Admin\Finance\TransactionController;
use App\Http\Controllers\Admin\Finance\WithdrawalController;
use App\Http\Controllers\Admin\Marketing\CouponController;
use App\Http\Controllers\Admin\Marketing\CouponRedeemController;
use App\Http\Controllers\Admin\Marketing\PopupController;
use App\Http\Controllers\Admin\Marketing\SubscriberController;
use App\Http\Controllers\Admin\Notifications\EmailTemplateController;
use App\Http\Controllers\Admin\Notifications\NotificationLogController;
use App\Http\Controllers\Admin\Notifications\NotificationSettingsController;
use App\Http\Controllers\Admin\Notifications\SmsConfigController;
use App\Http\Controllers\Admin\Notifications\SmsTemplateController;
use App\Http\Controllers\Admin\Reviews\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\Sales\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\Sales\OrderStatusController;
use App\Http\Controllers\Admin\Settings\ApiKeyController;
use App\Http\Controllers\Admin\Settings\CurrencyController;
use App\Http\Controllers\Admin\Settings\LanguageController;
use App\Http\Controllers\Admin\Settings\ProfileController;
use App\Http\Controllers\Admin\Settings\SettingsController;
use App\Http\Controllers\Admin\Settings\SsoSettingsController;
use App\Http\Controllers\Admin\Settings\TranslationController;
use App\Http\Controllers\Admin\Tools\AddonController;
use App\Http\Controllers\Admin\Tools\MaintenanceController;
use App\Http\Controllers\Admin\Tools\SystemController;
use App\Http\Controllers\Admin\Tools\UserImportController;
use App\Http\Controllers\Admin\Vendors\VendorController;
use App\Http\Controllers\Catalog\BarcodeController;
use App\Http\Controllers\Catalog\DataTransferController;
use App\Http\Controllers\Panel\NotificationController as PanelNotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('index');
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::put('/dashboard/layout', [DashboardController::class, 'updateLayout'])->name('dashboard.layout.update');
Route::post('/dashboard/widget/forget-cache', [DashboardController::class, 'forgetCache'])->name('dashboard.forget-cache');

// Personnel: Users, Roles, Activity, Ledger, Impersonation (B-18)
Route::prefix('user')->name('users.')->group(function (): void {
    Route::get('/list', [UserController::class, 'index'])->name('index');
    Route::get('/create', [UserController::class, 'create'])->name('create');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::get('/edit/{user}', [UserController::class, 'edit'])->name('edit');
    Route::put('/{user}', [UserController::class, 'update'])->name('update');
    Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity');
    Route::get('/{user}/ledger', [UserLedgerController::class, 'show'])->name('ledger');
});

Route::post('/impersonate/{user}', [ImpersonationController::class, 'start'])->name('impersonate.start');

Route::prefix('role')->name('roles.')->group(function (): void {
    Route::get('/list', [RoleController::class, 'index'])->name('index');
    Route::post('/', [RoleController::class, 'store'])->name('store');
    Route::put('/{role}', [RoleController::class, 'update'])->name('update');
    Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
});

// Profile & password
Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::get('/preference/password', [ProfileController::class, 'editPassword'])->name('preference.password');
Route::put('/preference/password', [ProfileController::class, 'updatePassword'])->name('preference.password.update');

// Settings groups (B-08)
Route::prefix('settings')->name('settings.')->group(function (): void {
    Route::get('/general', [SettingsController::class, 'edit'])->defaults('group', 'general')->name('general');
    Route::get('/preference', [SettingsController::class, 'edit'])->defaults('group', 'preference')->name('preference');
    Route::get('/maintenance', [SettingsController::class, 'edit'])->defaults('group', 'maintenance')->name('maintenance');
    Route::get('/email', [SettingsController::class, 'edit'])->defaults('group', 'email')->name('email');
    Route::post('/email/test', [SettingsController::class, 'sendTestEmail'])->name('email.test');
    Route::get('/verify-email', [SettingsController::class, 'edit'])->defaults('group', 'verify-email')->name('verify-email');
    Route::get('/order', [SettingsController::class, 'edit'])->defaults('group', 'order')->name('order');
    Route::get('/product', [SettingsController::class, 'edit'])->defaults('group', 'product')->name('product');
    Route::get('/invoice', [SettingsController::class, 'edit'])->defaults('group', 'invoice')->name('invoice');
    Route::get('/api', [SettingsController::class, 'edit'])->defaults('group', 'api')->name('api');

    Route::put('/{group}', [SettingsController::class, 'update'])
        ->whereIn('group', ['general', 'preference', 'maintenance', 'email', 'verify-email', 'order', 'product', 'invoice', 'api'])
        ->name('update');
});

// Currencies CRUD
Route::get('/settings/currency', [CurrencyController::class, 'index'])->name('currencies.index');
Route::post('/settings/currency', [CurrencyController::class, 'store'])->name('currencies.store');
Route::put('/settings/currency/{currency}', [CurrencyController::class, 'update'])->name('currencies.update');
Route::delete('/settings/currency/{currency}', [CurrencyController::class, 'destroy'])->name('currencies.destroy');

// Languages & UI Translations
Route::get('/languages', [LanguageController::class, 'index'])->name('languages.index');
Route::post('/languages', [LanguageController::class, 'store'])->name('languages.store');
Route::put('/languages/{language}', [LanguageController::class, 'update'])->name('languages.update');
Route::delete('/languages/{language}', [LanguageController::class, 'destroy'])->name('languages.destroy');
Route::get('/languages/{language}/translations', [TranslationController::class, 'index'])->name('languages.translations.index');
Route::put('/languages/{language}/translations', [TranslationController::class, 'update'])->name('languages.translations.update');

// API Keys (Sanctum personal access tokens)
Route::get('/api-keys', [ApiKeyController::class, 'index'])->name('api-keys.index');
Route::post('/api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
Route::delete('/api-keys/{tokenId}', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');

// Social Login (SSO) settings (B-48b)
Route::get('/sso-service', [SsoSettingsController::class, 'edit'])->name('settings.sso.edit');
Route::put('/sso-service', [SsoSettingsController::class, 'update'])->name('settings.sso.update');

// Catalog: Categories (B-10)
Route::prefix('categories')->name('categories.')->group(function (): void {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::post('/', [CategoryController::class, 'store'])->name('store');
    Route::post('/reorder', [CategoryController::class, 'reorder'])->name('reorder');
    Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
    Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
});

// Catalog: Brands & Units (B-11)
Route::prefix('brands')->name('brands.')->group(function (): void {
    Route::get('/', [BrandController::class, 'index'])->name('index');
    Route::get('/create', [BrandController::class, 'create'])->name('create');
    Route::post('/', [BrandController::class, 'store'])->name('store');
    Route::get('/edit/{brand}', [BrandController::class, 'edit'])->name('edit');
    Route::put('/{brand}', [BrandController::class, 'update'])->name('update');
    Route::delete('/{brand}', [BrandController::class, 'destroy'])->name('destroy');
});

Route::get('/ajax/brands', [BrandController::class, 'search'])->name('ajax.brands');

Route::prefix('units')->name('units.')->group(function (): void {
    Route::get('/', [UnitController::class, 'index'])->name('index');
    Route::post('/', [UnitController::class, 'store'])->name('store');
    Route::put('/{unit}', [UnitController::class, 'update'])->name('update');
    Route::delete('/{unit}', [UnitController::class, 'destroy'])->name('destroy');
});

// Catalog: Attributes (B-12)
Route::prefix('attributes')->name('attributes.')->group(function (): void {
    Route::get('/', [AttributeController::class, 'index'])->name('index');
    Route::get('/create', [AttributeController::class, 'create'])->name('create');
    Route::post('/', [AttributeController::class, 'store'])->name('store');
    Route::get('/edit/{attribute}', [AttributeController::class, 'edit'])->name('edit');
    Route::put('/{attribute}', [AttributeController::class, 'update'])->name('update');
    Route::delete('/{attribute}', [AttributeController::class, 'destroy'])->name('destroy');
});

// Catalog: Products core (B-13)
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/pending/products', [ProductController::class, 'pending'])->name('products.pending');
Route::get('/product/create', [ProductController::class, 'create'])->name('products.create');
Route::post('/products', [ProductController::class, 'store'])->name('products.store');
Route::post('/products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
Route::get('/product/edit/{product:code}', [ProductController::class, 'edit'])->name('products.edit');
Route::get('/product/duplicate/{product:code}', [ProductController::class, 'duplicate'])->name('products.duplicate');
Route::put('/products/{product:code}', [ProductController::class, 'update'])->name('products.update');
Route::post('/products/{product:code}/approve', [ProductController::class, 'approve'])->name('products.approve');
Route::post('/products/{product:code}/reject', [ProductController::class, 'reject'])->name('products.reject');
Route::delete('/products/{product:code}', [ProductController::class, 'destroy'])->name('products.destroy');
Route::post('/products/downloads/upload', [ProductController::class, 'uploadDownload'])->name('products.downloads.upload');
Route::get('/ajax/products', [ProductController::class, 'search'])->name('ajax.products');
Route::post('/ajax/products/variations/generate', [ProductVariationController::class, 'generate'])->name('ajax.products.variations.generate');

// Custom Fields (B-15)
Route::prefix('custom-fields')->name('custom-fields.')->group(function (): void {
    Route::get('/', [CustomFieldController::class, 'index'])->name('index');
    Route::get('/create', [CustomFieldController::class, 'create'])->name('create');
    Route::post('/', [CustomFieldController::class, 'store'])->name('store');
    Route::get('/{customField}/edit', [CustomFieldController::class, 'edit'])->name('edit');
    Route::put('/{customField}', [CustomFieldController::class, 'update'])->name('update');
    Route::delete('/{customField}', [CustomFieldController::class, 'destroy'])->name('destroy');
});

// Customers (B-19)
Route::prefix('customers')->name('customers.')->group(function (): void {
    Route::get('/', [CustomerController::class, 'index'])->name('index');
    Route::get('/create', [CustomerController::class, 'create'])->name('create');
    Route::post('/', [CustomerController::class, 'store'])->name('store');
    Route::get('/edit/{customer}', [CustomerController::class, 'edit'])->name('edit');
    Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
    Route::patch('/{customer}/status', [CustomerController::class, 'updateStatus'])->name('status');
    Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
});

// Vendors (B-20)
Route::prefix('vendors')->name('vendors.')->group(function (): void {
    Route::get('/', [VendorController::class, 'index'])->name('index');
    Route::get('/create', [VendorController::class, 'create'])->name('create');
    Route::post('/', [VendorController::class, 'store'])->name('store');
    Route::get('/edit/{vendor}', [VendorController::class, 'edit'])->name('edit');
    Route::put('/{vendor}', [VendorController::class, 'update'])->name('update');
    Route::post('/{vendor}/approve', [VendorController::class, 'approve'])->name('approve');
    Route::post('/{vendor}/reject', [VendorController::class, 'reject'])->name('reject');
    Route::post('/{vendor}/suspend', [VendorController::class, 'suspend'])->name('suspend');
    Route::delete('/{vendor}', [VendorController::class, 'destroy'])->name('destroy');
});

// Product Import/Export & Barcode (B-17)
Route::get('/import/products', [DataTransferController::class, 'showImport'])->name('products.import');
Route::post('/import/products', [DataTransferController::class, 'storeImport'])->name('products.import.store');
Route::get('/import/products/sample', [DataTransferController::class, 'downloadSample'])->name('products.import.sample');
Route::get('/export/products', [DataTransferController::class, 'showExport'])->name('products.export');
Route::post('/export/products', [DataTransferController::class, 'storeExport'])->name('products.export.store');
Route::get('/imports', [DataTransferController::class, 'imports'])->name('imports.index');
Route::get('/exports', [DataTransferController::class, 'exports'])->name('exports.index');
Route::get('/exports/{transfer}/download', [DataTransferController::class, 'downloadExport'])->name('exports.download');

Route::get('/barcode/product', [BarcodeController::class, 'product'])->name('barcode.product');
Route::get('/barcode/settings', [BarcodeController::class, 'settings'])->name('barcode.settings');
Route::put('/barcode/settings', [BarcodeController::class, 'updateSettings'])->name('barcode.settings.update');

// Marketing: Popups & Subscribers (B-22c)
Route::get('/popups', [PopupController::class, 'index'])->name('popups.index');
Route::get('/popup/create', [PopupController::class, 'create'])->name('popups.create');
Route::post('/popups', [PopupController::class, 'store'])->name('popups.store');
Route::get('/popup/show/{popup}', [PopupController::class, 'show'])->name('popups.show');
Route::get('/popup/edit/{popup}', [PopupController::class, 'edit'])->name('popups.edit');
Route::put('/popups/{popup}', [PopupController::class, 'update'])->name('popups.update');
Route::delete('/popups/{popup}', [PopupController::class, 'destroy'])->name('popups.destroy');

Route::get('/subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
Route::get('/subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
Route::delete('/subscribers/{subscriber}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');

// Marketing: Coupons & Redeems (B-25)
Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
Route::get('/coupon/create', [CouponController::class, 'create'])->name('coupons.create');
Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');
Route::get('/coupon/edit/{coupon}', [CouponController::class, 'edit'])->name('coupons.edit');
Route::put('/coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
Route::get('/coupon-redeems', [CouponRedeemController::class, 'index'])->name('coupon-redeems.index');

// Finance: Payment Gateways (B-28a)
Route::get('/payment-gateways', [PaymentGatewayController::class, 'index'])->name('payment-gateways.index');
Route::put('/payment-gateways/{code}', [PaymentGatewayController::class, 'update'])->name('payment-gateways.update');

// Sales: Order Management & Order Statuses (B-30)
Route::get('/order-statuses', [OrderStatusController::class, 'index'])->name('order-statuses.index');
Route::post('/order-statuses', [OrderStatusController::class, 'store'])->name('order-statuses.store');
Route::put('/order-statuses/{orderStatus}', [OrderStatusController::class, 'update'])->name('order-statuses.update');
Route::delete('/order-statuses/{orderStatus}', [OrderStatusController::class, 'destroy'])->name('order-statuses.destroy');

Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
Route::get('/orders/create', [AdminOrderController::class, 'create'])->name('orders.create');
Route::post('/orders', [AdminOrderController::class, 'store'])->name('orders.store');
Route::get('/orders/view/{number}', [AdminOrderController::class, 'show'])->name('orders.show');
Route::post('/orders/{number}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
Route::post('/orders/{number}/mark-paid', [AdminOrderController::class, 'markPaid'])->name('orders.mark-paid');
Route::post('/orders/{number}/notes', [AdminOrderController::class, 'addNote'])->name('orders.notes.store');
Route::post('/orders/{number}/shipments', [AdminOrderController::class, 'storeShipment'])->name('orders.shipments.store');
Route::get('/orders/{number}/invoice', [AdminOrderController::class, 'invoice'])->name('orders.invoice');
Route::delete('/orders/{number}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');

// Finance: Transactions & Withdrawals (B-31)
Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
Route::get('/transaction/edit/{transaction}', [TransactionController::class, 'edit'])->name('transactions.edit');
Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');

Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
Route::get('/withdrawal/edit/{withdrawal}', [WithdrawalController::class, 'edit'])->name('withdrawals.edit');
Route::put('/withdrawals/{withdrawal}', [WithdrawalController::class, 'update'])->name('withdrawals.update');

// Reviews (B-32)
Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
Route::get('/reviews/view/{review}', [AdminReviewController::class, 'show'])->name('reviews.show');
Route::post('/reviews/{review}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
Route::post('/reviews/{review}/reject', [AdminReviewController::class, 'reject'])->name('reviews.reject');
Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

// Notifications, Email Templates, SMS Gateways & Logs (B-34)
Route::prefix('email-templates')->name('email-templates.')->group(function (): void {
    Route::get('/', [EmailTemplateController::class, 'index'])->name('index');
    Route::get('/{emailTemplate}/edit', [EmailTemplateController::class, 'edit'])->name('edit');
    Route::put('/{emailTemplate}', [EmailTemplateController::class, 'update'])->name('update');
    Route::post('/{emailTemplate}/preview', [EmailTemplateController::class, 'preview'])->name('preview');
});

Route::prefix('sms')->name('sms.')->group(function (): void {
    Route::get('/configs', [SmsConfigController::class, 'edit'])->name('configs');
    Route::put('/configs', [SmsConfigController::class, 'update'])->name('configs.update');
    Route::post('/test', [SmsConfigController::class, 'sendTest'])->name('test');
    Route::get('/templates', [SmsTemplateController::class, 'index'])->name('templates.index');
    Route::get('/templates/{smsTemplate}/edit', [SmsTemplateController::class, 'edit'])->name('templates.edit');
    Route::put('/templates/{smsTemplate}', [SmsTemplateController::class, 'update'])->name('templates.update');
});

Route::prefix('notifications')->name('notifications.')->group(function (): void {
    Route::get('/', [PanelNotificationController::class, 'index'])->name('index');
    Route::get('/settings', [NotificationSettingsController::class, 'index'])->name('settings');
    Route::put('/settings', [NotificationSettingsController::class, 'update'])->name('settings.update');
    Route::get('/logs', [NotificationLogController::class, 'logs'])->name('logs');
    Route::post('/mark-as-read', [PanelNotificationController::class, 'markAsRead'])->name('mark-as-read');
});

Route::get('/ajax/notifications', [PanelNotificationController::class, 'ajaxList'])->name('ajax.notifications');
Route::get('/otp-logs', [NotificationLogController::class, 'otpLogs'])->name('otp-logs.index');

// Tools, Import Users, Addon Manager, System Info & Cache (B-43)
Route::get('/import/users', [UserImportController::class, 'show'])->name('users.import');
Route::post('/import/users', [UserImportController::class, 'store'])->name('users.import.store');
Route::get('/import/users/sample', [UserImportController::class, 'sample'])->name('users.import.sample');
Route::delete('/data-transfers/{transfer}', [DataTransferController::class, 'destroy'])->name('data-transfers.destroy');

Route::get('/addons', [AddonController::class, 'index'])->name('addons.index');
Route::post('/addons/{module}/enable', [AddonController::class, 'enable'])->name('addons.enable');
Route::post('/addons/{module}/disable', [AddonController::class, 'disable'])->name('addons.disable');

Route::get('/system-info', [SystemController::class, 'info'])->name('system-info');
Route::post('/tools/cache-clear', [SystemController::class, 'clearCache'])->name('tools.cache-clear');
Route::get('/system-update', [SystemController::class, 'updateView'])->name('system-update');
Route::get('/version/check', [SystemController::class, 'versionCheck'])->name('version.check');

// Migration & Settings (super admin only): clear caches, run new migrations
Route::get('/tools/maintenance', [MaintenanceController::class, 'index'])->name('tools.maintenance');
Route::post('/tools/maintenance/cache', [MaintenanceController::class, 'clearCache'])->name('tools.maintenance.cache');
Route::post('/tools/maintenance/migrate', [MaintenanceController::class, 'migrate'])->name('tools.maintenance.migrate');
Route::post('/tools/maintenance/demo-images', [MaintenanceController::class, 'demoImages'])->name('tools.maintenance.demo-images');
