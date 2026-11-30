<?php

namespace Modules\MediaManager\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Modules\MediaManager\Models\Media;
use Throwable;

class GenerateMediaConversions implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $mediaId) {}

    public function handle(): void
    {
        $media = Media::find($this->mediaId);

        if ($media === null || ! str_starts_with($media->mime_type, 'image/')) {
            return;
        }

        if ($media->extension === 'svg') {
            return;
        }

        $disk = Storage::disk($media->disk);
        $sourcePath = $media->relativePath();

        if (! $disk->exists($sourcePath)) {
            return;
        }

        try {
            $manager = ImageManager::usingDriver(Driver::class);
            $contents = $disk->get($sourcePath);
            $image = $manager->decode($contents);

            if ($media->width === null || $media->height === null) {
                $media->width = $image->width();
                $media->height = $image->height();
            }

            $baseName = pathinfo($media->filename, PATHINFO_FILENAME);
            $conversions = $media->conversions ?? [];

            if (function_exists('imagewebp')) {
                $thumbName = "{$baseName}-150.webp";
                $thumbImage = $manager->decode($contents)->cover(150, 150)->encode(new WebpEncoder(quality: 82));
                $disk->put($media->relativePath($thumbName), (string) $thumbImage);
                $conversions['thumb'] = $thumbName;

                $mediumName = "{$baseName}-600.webp";
                $mediumImage = $manager->decode($contents)->scaleDown(width: 600)->encode(new WebpEncoder(quality: 85));
                $disk->put($media->relativePath($mediumName), (string) $mediumImage);
                $conversions['medium'] = $mediumName;
            }

            $media->conversions = $conversions;
            $media->save();
        } catch (Throwable) {
            // Keep original upload intact if image processing fails on an edge file.
        }
    }
}
