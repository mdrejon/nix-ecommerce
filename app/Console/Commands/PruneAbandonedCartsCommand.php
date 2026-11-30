<?php

namespace App\Console\Commands;

use App\Models\Cart;
use Illuminate\Console\Command;

class PruneAbandonedCartsCommand extends Command
{
    protected $signature = 'carts:prune {--days=30 : Delete guest carts inactive for more than this many days}';

    protected $description = 'Prune abandoned guest shopping carts older than the specified retention days';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $deleted = Cart::query()
            ->whereNull('user_id')
            ->where('last_activity_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deleted} abandoned guest cart(s).");

        return self::SUCCESS;
    }
}
