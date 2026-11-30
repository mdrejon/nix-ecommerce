<?php

use Illuminate\Support\Facades\Route;
use Modules\Delivery\Http\Controllers\Vendor\AssignmentController;

Route::prefix('delivery')->name('delivery.')->group(function (): void {
    Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
});
