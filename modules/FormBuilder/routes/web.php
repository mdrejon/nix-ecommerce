<?php

use Illuminate\Support\Facades\Route;
use Modules\FormBuilder\Http\Controllers\Storefront\PublicFormController;

Route::post('/forms/{slug}', [PublicFormController::class, 'submit'])
    ->middleware('throttle:10,1')
    ->name('forms.submit');
