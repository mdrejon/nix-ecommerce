<?php

use Illuminate\Support\Facades\Route;
use Modules\FormBuilder\Http\Controllers\Account\KycController;

Route::get('/kyc', [KycController::class, 'edit'])->name('kyc.edit');
Route::post('/kyc', [KycController::class, 'submit'])->name('kyc.submit');
