<?php

use Illuminate\Support\Facades\Route;
use Modules\MediaManager\Http\Controllers\Admin\MediaController;
use Modules\MediaManager\Http\Controllers\MediaPickerController;

Route::get('/uploaded-files', [MediaController::class, 'index'])->name('media.index');
Route::get('/uploaded-files/create', [MediaController::class, 'create'])->name('media.create');
Route::post('/uploaded-files', [MediaController::class, 'store'])->name('media.store');
Route::delete('/uploaded-files/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

Route::get('/ajax/media', [MediaPickerController::class, 'index'])->name('ajax.media.index');
Route::post('/ajax/media', [MediaPickerController::class, 'store'])->name('ajax.media.store');
