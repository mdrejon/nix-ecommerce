<?php

namespace App\Console\Commands\Modules;

use App\Support\Modules\ModuleManager;
use Illuminate\Console\Command;
use Throwable;

class ModuleDisableCommand extends Command
{
    protected $signature = 'module:disable {name : Module name}';

    protected $description = 'Disable a module';

    public function handle(ModuleManager $modules): int
    {
        $name = (string) $this->argument('name');

        try {
            $modules->disable($name);
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Module [{$name}] disabled.");

        return self::SUCCESS;
    }
}
