<?php

namespace Modules\AdvanceReport\Console\Commands;

use Illuminate\Console\Command;
use Modules\AdvanceReport\Services\DailyStatsService;

class RebuildDailyStatsCommand extends Command
{
    protected $signature = 'reports:rebuild {--from= : Start date (Y-m-d)} {--to= : End date (Y-m-d)}';

    protected $description = 'Rebuild daily_sales_stats aggregates from orders and refunds';

    public function handle(DailyStatsService $service): int
    {
        $from = (string) ($this->option('from') ?: now()->subDays(29)->toDateString());
        $to = (string) ($this->option('to') ?: now()->toDateString());

        $count = $service->rebuildRange($from, $to);

        $this->components->info("Rebuilt {$count} daily_sales_stats row(s) from {$from} to {$to}.");

        return self::SUCCESS;
    }
}
