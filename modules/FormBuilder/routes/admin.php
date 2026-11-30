<?php

use Illuminate\Support\Facades\Route;
use Modules\FormBuilder\Http\Controllers\Admin\FormController;
use Modules\FormBuilder\Http\Controllers\Admin\SubmissionController;

Route::prefix('forms')->name('forms.')->group(function (): void {
    Route::get('/', [FormController::class, 'index'])->name('index');
    Route::get('/create', [FormController::class, 'create'])->name('create');
    Route::post('/', [FormController::class, 'store'])->name('store');
    Route::get('/kyc-form', [FormController::class, 'kyc'])->name('kyc');
    Route::put('/kyc-form/settings', [FormController::class, 'updateKycSettings'])->name('kyc.settings');
    Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
    Route::post('/submissions/{submission}/review', [SubmissionController::class, 'review'])->name('submissions.review');
    Route::get('/submissions/{submission}/files/{media}', [SubmissionController::class, 'downloadFile'])->name('submissions.file');
    Route::get('/{form}/edit', [FormController::class, 'edit'])->name('edit');
    Route::put('/{form}', [FormController::class, 'update'])->name('update');
    Route::delete('/{form}', [FormController::class, 'destroy'])->name('destroy');
});
