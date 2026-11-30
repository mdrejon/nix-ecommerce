<?php

namespace Tests\Feature;

use App\Support\Modules\ModuleManager;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModuleSystemTest extends TestCase
{
    public function test_fixture_module_registers_routes_only_when_enabled(): void
    {
        $statusesPath = storage_path('framework/testing/fixture_statuses_'.uniqid().'.json');

        try {
            $manager = new ModuleManager(base_path('tests/Fixtures/modules'), $statusesPath);
            $this->assertFalse($manager->isEnabled('Hello'));

            $manager->enable('Hello');
            $this->assertTrue($manager->isEnabled('Hello'));

            if (! array_key_exists('storefront', Route::getMiddleware())) {
                $this->app['router']->aliasMiddleware('storefront', SubstituteBindings::class);
            }

            foreach ($manager->enabled() as $module) {
                foreach ($module['providers'] as $provider) {
                    $this->app->register($provider);
                }
            }

            $this->app['router']->getRoutes()->refreshNameLookups();

            $this->assertTrue(Route::has('hello.ping'));
            $this->getJson('/_test/hello')
                ->assertOk()
                ->assertJson(['module' => 'Hello', 'ok' => true]);

            $manager->disable('Hello');
            $this->assertFalse($manager->isEnabled('Hello'));
        } finally {
            File::delete($statusesPath);
        }
    }

    public function test_module_make_command_creates_full_module_tree(): void
    {
        $target = base_path('modules/TempVerifyModule');

        try {
            $this->artisan('module:make', ['name' => 'TempVerifyModule', '--force' => true])
                ->assertSuccessful();

            $this->assertFileExists($target.'/module.json');
            $this->assertFileExists($target.'/Providers/TempVerifyModuleServiceProvider.php');
            $this->assertFileExists($target.'/routes/admin.php');
            $this->assertFileExists($target.'/routes/vendor.php');
            $this->assertFileExists($target.'/routes/web.php');
            $this->assertFileExists($target.'/database/seeders/TempVerifyModuleDatabaseSeeder.php');
            $this->assertFileExists($target.'/lang/en.json');
            $this->assertFileExists($target.'/resources/js/Pages/.gitkeep');
            $this->assertFileExists($target.'/resources/css/.gitkeep');
        } finally {
            File::deleteDirectory($target);
        }
    }
}
