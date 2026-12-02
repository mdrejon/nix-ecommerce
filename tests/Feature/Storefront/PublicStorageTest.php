<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\MediaManager\Models\Media;
use Tests\TestCase;

class PublicStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_disk_files_are_served_without_a_storage_symlink_or_session(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/demo/photo.webp', 'image-bytes');

        $response = $this->get('/storage/uploads/demo/photo.webp');

        $response->assertOk();
        $this->assertSame('image-bytes', file_get_contents($response->baseResponse->getFile()->getPathname()));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $response->assertCookieMissing(config('session.cookie'));
    }

    public function test_missing_public_file_returns_not_found(): void
    {
        Storage::fake('public');

        $this->get('/storage/uploads/demo/missing.webp')->assertNotFound();
    }

    public function test_files_outside_the_public_disk_are_never_served(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('local')->put('secret.txt', 'private');

        $this->get('/storage/secret.txt')->assertNotFound();
        $this->get('/storage/..%2F..%2F.env')->assertNotFound();
        $this->get('/storage/uploads/..%2F..%2Fprivate%2Fsecret.txt')->assertNotFound();
    }

    public function test_media_urls_are_root_relative_so_they_work_on_any_host(): void
    {
        config(['app.url' => 'nixonline.example.com']);

        $media = Media::query()->create([
            'disk' => 'public',
            'directory' => 'uploads/demo',
            'filename' => 'photo.webp',
            'original_name' => 'photo.webp',
            'mime_type' => 'image/webp',
            'extension' => 'webp',
            'size' => 11,
            'conversions' => ['thumb' => 'photo-150.webp', 'medium' => 'photo-600.webp'],
        ]);

        $this->assertSame('/storage/uploads/demo/photo.webp', $media->url);
        $this->assertSame('/storage/uploads/demo/photo-600.webp', $media->medium_url);
    }
}
