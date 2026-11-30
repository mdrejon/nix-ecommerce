<?php

namespace App\Console\Commands\Modules;

use App\Support\Modules\ModuleManager;
use Illuminate\Console\Command;

class ModuleSeedCommand extends Command
{
    protected $signature = 'module:seed {name : Module name}';

    protected $description = 'Run the database seeder for a module';

    public function handle(ModuleManager $modules): int
    {
        $name = (string) $this->argument('name');
        $module = $modules->find($name);

        if ($module === null) {
            $this->components->error("Module [{$name}] not found.");

            return self::FAILURE;
        }

        $seederClass = "Modules\\{$module['name']}\\Database\\Seeders\\{$module['name']}DatabaseSeeder";

        if (! class_exists($seederClass)) {
            $this->components->error("Seeder [{$seederClass}] not found.");

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => $seederClass, '--force' => true]);

        return self::SUCCESS;
    }
}
