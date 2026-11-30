<?php

use Illuminate\Support\Facades\Route;
use Modules\MediaManager\Http\Controllers\MediaPickerController;

Route::get('/ajax/media', [MediaPickerController::class, 'index'])->name('ajax.media.index');
Route::post('/ajax/media', [MediaPickerController::class, 'store'])->name('ajax.media.store');
