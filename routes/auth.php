<?php

use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PhonePasswordResetController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Storefront\SellerSignupController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/seller/sign-up', [SellerSignupController::class, 'create'])->name('seller.signup');
    Route::post('/seller/sign-up', [SellerSignupController::class, 'store'])->name('seller.signup.store');

    Route::post('/forgot-password/otp', [PhonePasswordResetController::class, 'send'])
        ->middleware('throttle:5,1')
        ->name('password.otp.send');
    Route::post('/reset-password/otp', [PhonePasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.otp.reset');

    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('auth.social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('auth.social.callback');
});

Route::post('/otp/send', [OtpController::class, 'send'])->name('otp.send');
Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.verify');
