<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => Cache::forever('scheduler.last_heartbeat', now()->toIso8601String()))->everyFiveMinutes();
Schedule::command('carts:prune')->daily();
Schedule::command('orders:cancel-unpaid')->everyFifteenMinutes();
Schedule::command('earnings:release')->daily();
Schedule::command('seo:sitemap')->dailyAt('02:00');
Schedule::command('backup:run --keep=7')->dailyAt('03:00');
