<?php

use Illuminate\Support\Facades\Route;
use Modules\Ticket\Http\Controllers\Vendor\TicketController;

Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
Route::get('/tickets/{ticket:number}', [TicketController::class, 'show'])->name('tickets.show');
Route::post('/tickets/{ticket:number}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
Route::post('/tickets/{ticket:number}/close', [TicketController::class, 'close'])->name('tickets.close');
