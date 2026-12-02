<?php

namespace Tests\Feature\Modules\MediaManager;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\MediaManager\Models\Media;
use Modules\MediaManager\Services\DemoMediaImporter;
use Tests\TestCase;

class MediaManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    public function test_admin_can_view_upload_and_delete_media_with_conversions(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get('/admin/uploaded-files')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('MediaManager::Admin/Media/Index')
                ->has('items.data')
                ->has('filters')
                ->has('stats')
            );

        $file = UploadedFile::fake()->image('banner.png', 800, 600);

        $this->actingAs($admin)
            ->post('/admin/uploaded-files', ['files' => [$file]])
            ->assertRedirect(route('admin.media.index'));

        $media = Media::firstOrFail();
        $this->assertSame('banner.png', $media->original_name);
        $this->assertSame(800, $media->width);
        $this->assertSame(600, $media->height);
        Storage::disk('public')->assertExists($media->relativePath());

        if (function_exists('imagewebp')) {
            $this->assertArrayHasKey('thumb', $media->conversions);
            $this->assertArrayHasKey('medium', $media->conversions);
            Storage::disk('public')->assertExists($media->relativePath($media->conversions['thumb']));
            Storage::disk('public')->assertExists($media->relativePath($media->conversions['medium']));
        }

        $this->actingAs($admin)
            ->delete("/admin/uploaded-files/{$media->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($media->relativePath());
    }

    public function test_deleting_attached_media_is_blocked_unless_forced(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);
        $this->actingAs($admin)->post('/admin/uploaded-files', ['file' => $file]);

        $media = Media::firstOrFail();
        $admin->forceFill(['avatar_id' => $media->id])->save();

        $this->actingAs($admin)
            ->delete("/admin/uploaded-files/{$media->id}")
            ->assertSessionHasErrors('media');

        $this->assertDatabaseHas('media', ['id' => $media->id]);

        $this->actingAs($admin)
            ->delete("/admin/uploaded-files/{$media->id}?force=1")
            ->assertRedirect();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->assertNull($admin->fresh()->avatar_id);
    }

    public function test_vendor_picker_is_isolated_to_own_media_and_guest_or_customer_blocked(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole('customer');
        $this->actingAs($customer)->get('/admin/uploaded-files')->assertForbidden();
        $this->actingAs($customer)->getJson('/vendor/ajax/media')->assertForbidden();

        $vendorAId = DB::table('vendors')->insertGetId([
            'name' => 'Shop A', 'slug' => 'shop-a', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $vendorBId = DB::table('vendors')->insertGetId([
            'name' => 'Shop B', 'slug' => 'shop-b', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $userA = User::factory()->create();
        $userA->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $vendorAId, 'user_id' => $userA->id, 'role' => 'owner', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $userB = User::factory()->create();
        $userB->assignRole('vendor');
        DB::table('vendor_user')->insert([
            'vendor_id' => $vendorBId, 'user_id' => $userB->id, 'role' => 'owner', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($userA)
            ->postJson('/vendor/ajax/media', ['file' => UploadedFile::fake()->image('a.jpg')])
            ->assertCreated();

        $this->actingAs($userB)
            ->postJson('/vendor/ajax/media', ['file' => UploadedFile::fake()->image('b.jpg')])
            ->assertCreated();

        $resA = $this->actingAs($userA)->getJson('/vendor/ajax/media')->assertOk();
        $this->assertCount(1, $resA->json('data'));
        $this->assertSame('a.jpg', $resA->json('data.0.name'));
    }

    public function test_demo_media_importer_imports_and_deduplicates(): void
    {
        $relative = 'phpunit-'.uniqid().'/demo-banner.jpg';
        $source = DemoMediaImporter::sourceRoot().'/'.$relative;
        File::ensureDirectoryExists(dirname($source));
        $image = UploadedFile::fake()->image('demo-banner.jpg', 40, 40);
        File::copy($image->getPathname(), $source);

        try {
            /** @var DemoMediaImporter $importer */
            $importer = app(DemoMediaImporter::class);

            $first = $importer->import($relative);
            $second = $importer->import('uploads/'.$relative);

            $this->assertNotNull($first);
            $this->assertSame($first->id, $second->id);
            Storage::disk('public')->assertExists($first->relativePath());
            $this->assertNull($importer->import('missing/file.jpg'));
        } finally {
            File::deleteDirectory(dirname($source));
        }
    }
}
