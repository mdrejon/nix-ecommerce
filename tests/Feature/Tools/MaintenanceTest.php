<?php

namespace Tests\Feature\Tools;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\CMS\Models\Slider;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole('super-admin');
    }

    public function test_super_admin_sees_migration_status_and_the_menu_entry(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('admin.tools.maintenance'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Tools/Maintenance')
                ->where('migrations.installed', true)
                ->where('migrations.pending', [])
                ->where('menu', fn ($menu): bool => collect($menu)->pluck('children')->flatten(1)->contains('key', 'configurations.maintenance'))
            );
    }

    public function test_only_super_admin_can_open_or_run_maintenance_actions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Artisan::shouldReceive('call')->never();

        $this->actingAs($admin)->get(route('admin.tools.maintenance'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.tools.maintenance.cache'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.tools.maintenance.migrate'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.tools.maintenance.demo-images'))->assertForbidden();
    }

    public function test_super_admin_can_fill_empty_storefront_image_slots(): void
    {
        Storage::fake('public');
        Bus::fake(); // skip thumbnail generation
        $slider = Slider::query()->create(['name' => 'Home Page Slider', 'slug' => 'home-page', 'is_active' => true]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.tools.maintenance.demo-images'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(4, $slider->slides()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'demo_images_seeded', 'user_id' => $this->superAdmin->id]);
    }

    public function test_super_admin_can_clear_caches_and_run_migrations(): void
    {
        Artisan::shouldReceive('call')->once()->with('optimize:clear')->andReturn(0);
        Artisan::shouldReceive('call')->once()->with('migrate', ['--force' => true])->andReturn(0);
        Artisan::shouldReceive('output')->andReturn('Nothing to migrate.');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.tools.maintenance.cache'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.tools.maintenance.migrate'))
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('maintenance_output', 'Nothing to migrate.');

        $this->assertDatabaseHas('activity_logs', ['action' => 'migrations_ran', 'user_id' => $this->superAdmin->id]);
    }
}
