<?php

use Illuminate\Support\Facades\Route;
use Modules\Blog\Http\Controllers\Storefront\BlogController;

Route::get('/blogs', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blogs/page={page}', [BlogController::class, 'redirectLegacyPage'])
    ->whereNumber('page')
    ->name('blog.legacy-page');
Route::get('/blog/details/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/blog-category/{slug}', [BlogController::class, 'category'])->name('blog.category');
