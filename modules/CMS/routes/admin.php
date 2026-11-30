<?php

use Illuminate\Support\Facades\Route;
use Modules\CMS\Http\Controllers\Admin\HomeBuilderController;
use Modules\CMS\Http\Controllers\Admin\HomePageController;
use Modules\CMS\Http\Controllers\Admin\PageController;
use Modules\CMS\Http\Controllers\Admin\SlideController;
use Modules\CMS\Http\Controllers\Admin\SliderController;
use Modules\CMS\Http\Controllers\Admin\ThemeOptionsController;

Route::prefix('page')->name('cms.')->group(function (): void {
    Route::get('/list', [PageController::class, 'index'])->name('pages.index');
    Route::get('/create', [PageController::class, 'create'])->name('pages.create');
    Route::post('/', [PageController::class, 'store'])->name('pages.store');
    Route::get('/edit/{page}', [PageController::class, 'edit'])->name('pages.edit');
    Route::put('/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

    Route::prefix('home')->name('homes.')->group(function (): void {
        Route::get('/list', [HomePageController::class, 'index'])->name('index');
        Route::get('/create', [HomePageController::class, 'create'])->name('create');
        Route::post('/', [HomePageController::class, 'store'])->name('store');
        Route::get('/edit/{page}', [HomePageController::class, 'edit'])->name('edit');
        Route::put('/{page}', [HomePageController::class, 'update'])->name('update');
        Route::post('/{page}/default', [HomePageController::class, 'setDefault'])->name('default');
        Route::delete('/{page}', [HomePageController::class, 'destroy'])->name('destroy');
    });

    Route::get('/builder/{page:slug}', [HomeBuilderController::class, 'show'])->name('builder.show');
    Route::put('/builder/{page:slug}', [HomeBuilderController::class, 'update'])->name('builder.update');
});

Route::get('/theme/list', [ThemeOptionsController::class, 'edit'])->name('cms.theme.edit');
Route::put('/theme/list', [ThemeOptionsController::class, 'update'])->name('cms.theme.update');

Route::prefix('sliders')->name('cms.sliders.')->group(function (): void {
    Route::get('/', [SliderController::class, 'index'])->name('index');
    Route::post('/', [SliderController::class, 'store'])->name('store');
    Route::put('/{slider}', [SliderController::class, 'update'])->name('update');
    Route::delete('/{slider}', [SliderController::class, 'destroy'])->name('destroy');

    Route::get('/{slider}/slides', [SlideController::class, 'index'])->name('slides.index');
    Route::post('/{slider}/slides', [SlideController::class, 'store'])->name('slides.store');
    Route::post('/{slider}/slides/reorder', [SlideController::class, 'reorder'])->name('slides.reorder');
    Route::put('/{slider}/slides/{slide}', [SlideController::class, 'update'])->name('slides.update');
    Route::delete('/{slider}/slides/{slide}', [SlideController::class, 'destroy'])->name('slides.destroy');
});
