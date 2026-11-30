<?php

namespace App\Console\Commands\Modules;

use App\Support\Modules\ModuleManager;
use Illuminate\Console\Command;
use Throwable;

class ModuleEnableCommand extends Command
{
    protected $signature = 'module:enable {name : Module name}';

    protected $description = 'Enable a module';

    public function handle(ModuleManager $modules): int
    {
        $name = (string) $this->argument('name');

        try {
            $modules->enable($name);
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$name}] enabled.");

        return self::SUCCESS;
    }
}
