<?php

namespace Tests\Unit;

use App\Support\Modules\ModuleManager;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class ModuleManagerTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = storage_path('framework/testing/modules_'.uniqid());
        File::ensureDirectoryExists($this->tempDir.'/modules/Base');
        File::ensureDirectoryExists($this->tempDir.'/modules/Child');
        File::ensureDirectoryExists($this->tempDir.'/modules/CoreReq');

        File::put($this->tempDir.'/modules/Base/module.json', json_encode([
            'name' => 'Base',
            'alias' => 'base',
            'priority' => 10,
            'type' => 'feature',
            'required' => false,
            'requires' => [],
            'providers' => [],
        ]));

        File::put($this->tempDir.'/modules/Child/module.json', json_encode([
            'name' => 'Child',
            'alias' => 'child',
            'priority' => 20,
            'type' => 'feature',
            'required' => false,
            'requires' => ['Base'],
            'providers' => [],
        ]));

        File::put($this->tempDir.'/modules/CoreReq/module.json', json_encode([
            'name' => 'CoreReq',
            'alias' => 'corereq',
            'priority' => 1,
            'type' => 'required',
            'required' => true,
            'requires' => [],
            'providers' => [],
        ]));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tempDir);
        parent::tearDown();
    }

    public function test_required_module_is_always_enabled_and_cannot_be_disabled(): void
    {
        $manager = new ModuleManager($this->tempDir.'/modules', $this->tempDir.'/statuses.json');

        $this->assertTrue($manager->isEnabled('CoreReq'));

        $this->expectException(RuntimeException::class);
        $manager->disable('CoreReq');
    }

    public function test_requires_validation_prevents_enabling_without_dependency_and_disabling_dependency(): void
    {
        $manager = new ModuleManager($this->tempDir.'/modules', $this->tempDir.'/statuses.json');

        $this->assertFalse($manager->isEnabled('Child'));

        try {
            $manager->enable('Child');
            $this->fail('Expected RuntimeException when dependency is disabled.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Base', $e->getMessage());
        }

        $manager->enable('Base');
        $manager->enable('Child');

        $this->assertTrue($manager->isEnabled('Base'));
        $this->assertTrue($manager->isEnabled('Child'));

        try {
            $manager->disable('Base');
            $this->fail('Expected RuntimeException when disabling dependency required by enabled module.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Child', $e->getMessage());
        }

        $manager->disable('Child');
        $manager->disable('Base');

        $this->assertFalse($manager->isEnabled('Child'));
        $this->assertFalse($manager->isEnabled('Base'));
    }

    public function test_enabling_missing_module_throws_invalid_argument_exception(): void
    {
        $manager = new ModuleManager($this->tempDir.'/modules', $this->tempDir.'/statuses.json');

        $this->expectException(InvalidArgumentException::class);
        $manager->enable('DoesNotExist');
    }
}
