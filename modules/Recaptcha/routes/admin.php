<?php

use Illuminate\Support\Facades\Route;
use Modules\Recaptcha\Http\Controllers\Admin\RecaptchaSettingsController;

Route::prefix('settings/recaptcha')->name('settings.recaptcha.')->group(function (): void {
    Route::get('/', [RecaptchaSettingsController::class, 'index'])->name('index');
    Route::put('/', [RecaptchaSettingsController::class, 'update'])->name('update');
});
