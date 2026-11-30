<?php

use Illuminate\Support\Facades\Route;

Route::get('/_test/hello', fn () => response()->json(['module' => 'Hello', 'ok' => true]))->name('hello.ping');
