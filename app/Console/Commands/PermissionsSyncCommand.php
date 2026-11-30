<?php

namespace App\Console\Commands;

use App\Support\Permissions;
use Illuminate\Console\Command;

class PermissionsSyncCommand extends Command
{
    protected $signature = 'permissions:sync {--guard=web : Auth guard name}';

    protected $description = 'Create any missing core and module permissions';

    public function handle(): int
    {
        $created = Permissions::syncToDatabase((string) $this->option('guard'));

        $this->components->info("Permissions synced ({$created} created).");

        return self::SUCCESS;
    }
}
