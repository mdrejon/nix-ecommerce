<?php

use Illuminate\Support\Facades\Route;
use Modules\Inventory\Http\Controllers\Admin\InventorySettingsController;
use Modules\Inventory\Http\Controllers\Admin\LocationController;
use Modules\Inventory\Http\Controllers\Admin\PurchaseOrderController;
use Modules\Inventory\Http\Controllers\Admin\StockController;
use Modules\Inventory\Http\Controllers\Admin\StockTransferController;
use Modules\Inventory\Http\Controllers\Admin\SupplierController;
use Modules\Inventory\Http\Controllers\Admin\TransactionController;

Route::prefix('inventory')->name('inventory.')->group(function (): void {
    // Stock overview & adjustments
    Route::get('/', [StockController::class, 'index'])->name('index');
    Route::get('/adjust', [StockController::class, 'adjustForm'])->name('adjust');
    Route::post('/adjust', [StockController::class, 'adjust'])->name('adjust.store');

    // Stock transactions (movements)
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');

    // Settings
    Route::get('/settings', [InventorySettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [InventorySettingsController::class, 'update'])->name('settings.update');

    // Locations
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::get('/locations/create', [LocationController::class, 'create'])->name('locations.create');
    Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
    Route::get('/locations/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
    Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

    // Suppliers
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('/suppliers/create', [SupplierController::class, 'create'])->name('suppliers.create');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])->name('suppliers.edit');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

    // Purchase Orders
    Route::get('/purchases', [PurchaseOrderController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [PurchaseOrderController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [PurchaseOrderController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [PurchaseOrderController::class, 'show'])->name('purchases.show');
    Route::get('/purchases/{purchase}/edit', [PurchaseOrderController::class, 'edit'])->name('purchases.edit');
    Route::put('/purchases/{purchase}', [PurchaseOrderController::class, 'update'])->name('purchases.update');
    Route::post('/purchases/{purchase}/order', [PurchaseOrderController::class, 'markOrdered'])->name('purchases.order');
    Route::get('/purchases/{purchase}/receive', [PurchaseOrderController::class, 'receiveForm'])->name('purchases.receive');
    Route::post('/purchases/{purchase}/receive', [PurchaseOrderController::class, 'receive'])->name('purchases.receive.store');
    Route::post('/purchases/{purchase}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchases.cancel');
    Route::get('/purchases/{purchase}/print', [PurchaseOrderController::class, 'print'])->name('purchases.print');

    // Stock Transfers
    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/create', [StockTransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [StockTransferController::class, 'store'])->name('transfers.store');
    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
    Route::get('/transfers/{transfer}/edit', [StockTransferController::class, 'edit'])->name('transfers.edit');
    Route::put('/transfers/{transfer}', [StockTransferController::class, 'update'])->name('transfers.update');
    Route::post('/transfers/{transfer}/ship', [StockTransferController::class, 'ship'])->name('transfers.ship');
    Route::get('/transfers/{transfer}/receive', [StockTransferController::class, 'receiveForm'])->name('transfers.receive');
    Route::post('/transfers/{transfer}/receive', [StockTransferController::class, 'receive'])->name('transfers.receive.store');
    Route::post('/transfers/{transfer}/cancel', [StockTransferController::class, 'cancel'])->name('transfers.cancel');
});
