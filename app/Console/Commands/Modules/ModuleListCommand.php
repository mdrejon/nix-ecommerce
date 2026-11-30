<?php

namespace App\Console\Commands\Modules;

use App\Support\Modules\ModuleManager;
use Illuminate\Console\Command;

class ModuleListCommand extends Command
{
    protected $signature = 'module:list';

    protected $description = 'List all discovered modules and their statuses';

    public function handle(ModuleManager $modules): int
    {
        $rows = $modules->all()->map(fn (array $module): array => [
            $module['name'],
            $module['type'] ?? 'feature',
            $module['priority'],
            $module['enabled'] ? 'Enabled' : 'Disabled',
            $module['required'] ? 'Yes' : 'No',
            implode(', ', $module['requires']) ?: '-',
        ])->all();

        if ($rows === []) {
            $this->components->info('No modules found.');

            return self::SUCCESS;
        }

        $this->table(['Name', 'Type', 'Priority', 'Status', 'Required', 'Requires'], $rows);

        return self::SUCCESS;
    }
}
