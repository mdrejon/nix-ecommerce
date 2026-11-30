<?php

namespace Tests\Feature\Tools;

use App\Enums\TransferDirection;
use App\Enums\TransferStatus;
use App\Models\ActivityLog;
use App\Models\DataTransfer;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ToolsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolesAndPermissionsSeeder::class]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->customer = User::factory()->create();
        $this->customer->assignRole('customer');
    }

    public function test_addon_manager_enable_disable_is_logged_and_blocks_required_modules(): void
    {
        $statusesPath = storage_path('app/modules_statuses.json');
        $originalContents = is_file($statusesPath) ? (string) file_get_contents($statusesPath) : null;

        try {
            $this->actingAs($this->admin)
                ->get(route('admin.addons.index'))
                ->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->component('Admin/Tools/Addons')
                    ->has('modules')
                );

            // Disable Blog -> logged
            $this->actingAs($this->admin)
                ->post(route('admin.addons.disable', 'Blog'))
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertFalse(app(ModuleManager::class)->isEnabled('Blog'));
            $this->assertTrue(ActivityLog::query()->where('action', 'module_disabled')->exists());

            // Enable Blog -> logged
            $this->actingAs($this->admin)
                ->post(route('admin.addons.enable', 'Blog'))
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertTrue(app(ModuleManager::class)->isEnabled('Blog'));
            $this->assertTrue(ActivityLog::query()->where('action', 'module_enabled')->exists());

            // Required module cannot be disabled
            $this->actingAs($this->admin)
                ->post(route('admin.addons.disable', 'Report'))
                ->assertRedirect()
                ->assertSessionHas('error');

            $this->assertTrue(app(ModuleManager::class)->isEnabled('Report'));
        } finally {
            if ($originalContents !== null) {
                file_put_contents($statusesPath, $originalContents);
                app(ModuleManager::class)->clearCache();
            }
        }
    }

    public function test_user_import_transfer_delete_system_info_cache_clear_and_version_check(): void
    {
        Storage::fake('local');

        $csv = "name,email,phone,role\nImported User,imported@example.com,+8801700009999,customer\n";
        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('admin.users.import.store'), ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $importedUser = User::query()->where('email', 'imported@example.com')->first();
        $this->assertNotNull($importedUser);
        $this->assertTrue($importedUser->hasRole('customer'));

        $transfer = DataTransfer::query()->where('entity', 'users')->where('direction', TransferDirection::Import)->firstOrFail();
        $this->assertSame(TransferStatus::Completed, $transfer->status);
        $this->assertSame(1, $transfer->processed_rows);

        // Hub lists user imports too, and deleting cleans up record + file
        $this->actingAs($this->admin)->get(route('admin.imports.index'))->assertOk();
        $this->actingAs($this->admin)->delete(route('admin.data-transfers.destroy', $transfer->id))->assertRedirect();
        $this->assertDatabaseMissing('data_transfers', ['id' => $transfer->id]);

        // System info, cache clear, system update, version check
        $this->actingAs($this->admin)
            ->get(route('admin.system-info'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Tools/SystemInfo')
                ->where('info.php_version', PHP_VERSION)
                ->has('info.extensions')
                ->has('info.writable_dirs')
            );

        $this->actingAs($this->admin)
            ->post(route('admin.tools.cache-clear'), ['target' => 'app'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(ActivityLog::query()->where('action', 'cache_cleared')->exists());

        $this->actingAs($this->admin)->get(route('admin.system-update'))->assertOk();
        $this->actingAs($this->admin)
            ->getJson(route('admin.version.check'))
            ->assertOk()
            ->assertJsonStructure(['version', 'laravel', 'php']);

        // Customer blocked
        $this->actingAs($this->customer)->get(route('admin.addons.index'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('admin.system-info'))->assertForbidden();
        $this->actingAs($this->customer)->post(route('admin.tools.cache-clear'))->assertForbidden();
    }
}
