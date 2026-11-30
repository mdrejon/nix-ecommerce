<?php

use Illuminate\Support\Facades\Route;
use Modules\Blog\Http\Controllers\Admin\BlogCategoryController;
use Modules\Blog\Http\Controllers\Admin\BlogPostController;

Route::get('/blogs', [BlogPostController::class, 'index'])->name('blogs.index');
Route::get('/blog/create', [BlogPostController::class, 'create'])->name('blogs.create');
Route::post('/blogs', [BlogPostController::class, 'store'])->name('blogs.store');
Route::get('/blog/edit/{post}', [BlogPostController::class, 'edit'])->name('blogs.edit');
Route::put('/blogs/{post}', [BlogPostController::class, 'update'])->name('blogs.update');
Route::delete('/blogs/{post}', [BlogPostController::class, 'destroy'])->name('blogs.destroy');

Route::prefix('blog/categories')->name('blog-categories.')->group(function (): void {
    Route::get('/', [BlogCategoryController::class, 'index'])->name('index');
    Route::post('/', [BlogCategoryController::class, 'store'])->name('store');
    Route::put('/{category}', [BlogCategoryController::class, 'update'])->name('update');
    Route::delete('/{category}', [BlogCategoryController::class, 'destroy'])->name('destroy');
});
