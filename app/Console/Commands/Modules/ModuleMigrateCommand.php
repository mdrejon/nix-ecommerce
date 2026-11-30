<?php

namespace App\Console\Commands\Modules;

use App\Support\Modules\ModuleManager;
use Illuminate\Console\Command;

class ModuleMigrateCommand extends Command
{
    protected $signature = 'module:migrate {name? : Optional module name} {--fresh : Freshly migrate}';

    protected $description = 'Run migrations for one or all enabled modules';

    public function handle(ModuleManager $modules): int
    {
        $name = $this->argument('name');

        $targets = $name !== null
            ? collect([$modules->find((string) $name)])->filter()
            : $modules->enabled();

        if ($targets->isEmpty()) {
            $this->components->warn($name !== null ? "Module [{$name}] not found." : 'No enabled modules to migrate.');

            return $name !== null ? self::FAILURE : self::SUCCESS;
        }

        foreach ($targets as $module) {
            $migrationsPath = $modules->path((string) $module['name'], 'database/migrations');

            if (! is_dir($migrationsPath)) {
                continue;
            }

            $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $migrationsPath);

            $this->components->info("Migrating module [{$module['name']}]...");
            $this->call($this->option('fresh') ? 'migrate:fresh' : 'migrate', [
                '--path' => $relativePath,
                '--force' => true,
            ]);
        }

        return self::SUCCESS;
    }
}
