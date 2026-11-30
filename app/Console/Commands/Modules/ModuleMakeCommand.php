<?php

namespace App\Console\Commands\Modules;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ModuleMakeCommand extends Command
{
    protected $signature = 'module:make {name : StudlyCase module name}
        {--type=feature : Module type (required|feature|payment|optional)}
        {--required : Mark the module as required}
        {--force : Overwrite existing files}';

    protected $description = 'Scaffold a new module inside modules/<Name>';

    public function handle(): int
    {
        $name = Str::studly((string) $this->argument('name'));
        $alias = Str::kebab($name);
        $required = (bool) $this->option('required');
        $type = $required ? 'required' : (string) $this->option('type');

        $basePath = base_path('modules'.DIRECTORY_SEPARATOR.$name);

        if (is_file($basePath.DIRECTORY_SEPARATOR.'module.json') && ! $this->option('force')) {
            $this->components->error("Module [{$name}] already exists. Use --force to overwrite.");

            return self::FAILURE;
        }

        $directories = [
            'Providers',
            'Http/Controllers/Admin',
            'Http/Controllers/Vendor',
            'Http/Controllers/Storefront',
            'Http/Requests',
            'Http/Resources',
            'Models',
            'Services',
            'Policies',
            'Enums',
            'Events',
            'Listeners',
            'Jobs',
            'database/migrations',
            'database/seeders',
            'database/factories',
            'routes',
            'lang',
            'resources/js/Pages/Admin',
            'resources/js/Pages/Vendor',
            'resources/js/Pages/Storefront',
            'resources/js/Components',
            'resources/css',
        ];

        foreach ($directories as $dir) {
            File::ensureDirectoryExists($basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $dir));
        }

        $replacements = [
            '{{NAME}}' => $name,
            '{{ALIAS}}' => $alias,
            '{{TYPE}}' => $type,
            '{{REQUIRED}}' => $required ? 'true' : 'false',
        ];

        $files = [
            'module.json.stub' => 'module.json',
            'provider.php.stub' => "Providers/{$name}ServiceProvider.php",
            'routes-admin.php.stub' => 'routes/admin.php',
            'routes-vendor.php.stub' => 'routes/vendor.php',
            'routes-web.php.stub' => 'routes/web.php',
            'seeder.php.stub' => "database/seeders/{$name}DatabaseSeeder.php",
            'lang-en.json.stub' => 'lang/en.json',
        ];

        foreach ($files as $stub => $target) {
            $stubContent = File::get(base_path('stubs/module/'.$stub));
            $content = str_replace(array_keys($replacements), array_values($replacements), $stubContent);
            File::put($basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $target), $content);
        }

        foreach (['resources/js/Pages/.gitkeep', 'resources/css/.gitkeep'] as $keep) {
            $keepPath = $basePath.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $keep);
            if (! is_file($keepPath)) {
                File::put($keepPath, '');
            }
        }

        $this->components->info("Module [{$name}] created at modules/{$name}.");

        return self::SUCCESS;
    }
}
