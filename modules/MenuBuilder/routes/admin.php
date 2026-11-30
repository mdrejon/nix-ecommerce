<?php

use Illuminate\Support\Facades\Route;
use Modules\MenuBuilder\Http\Controllers\Admin\MenuController;

Route::get('/menu-builder', [MenuController::class, 'index'])->name('menus.index');
Route::put('/menu-builder/{menu}', [MenuController::class, 'update'])->name('menus.update');
