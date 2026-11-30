<?php

use Illuminate\Support\Facades\Route;
use Modules\Ticket\Http\Controllers\Storefront\ChatController;

Route::middleware('auth')->group(function (): void {
    Route::get('/ajax/tickets/chat', [ChatController::class, 'show'])->name('ajax.tickets.chat');
    Route::post('/ajax/tickets/chat', [ChatController::class, 'store'])->name('ajax.tickets.chat.store');
});
