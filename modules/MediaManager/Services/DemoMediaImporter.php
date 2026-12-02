<?php

namespace Modules\MediaManager\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\MediaManager\Jobs\GenerateMediaConversions;
use Modules\MediaManager\Models\Media;

class DemoMediaImporter
{
    /**
     * Folder that holds demo assets to import (relative paths are resolved against it).
     */
    public static function sourceRoot(): string
    {
        return database_path('seeders/demo/uploads');
    }

    /**
     * Copy a demo asset from database/seeders/demo/uploads into storage and return a deduplicated Media row.
     */
    public function import(string $relativePath, ?int $vendorId = null, string $disk = 'public'): ?Media
    {
        $normalized = ltrim(str_replace('\\', '/', $relativePath), '/');
        $cleanPath = ltrim(str_starts_with($normalized, 'uploads/') ? substr($normalized, strlen('uploads/')) : $normalized, '/');
        $source = self::sourceRoot().DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);

        if (! is_file($source)) {
            return null;
        }

        $originalName = basename($source);
        $size = (int) filesize($source);

        $existing = Media::query()
            ->where('original_name', $originalName)
            ->where('size', $size)
            ->when($vendorId === null, fn ($q) => $q->whereNull('vendor_id'), fn ($q) => $q->where('vendor_id', $vendorId))
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        $directory = 'uploads/demo';
        $filename = Str::slug(pathinfo($source, PATHINFO_FILENAME)).'-'.substr(md5($cleanPath), 0, 8).'.'.$extension;
        $mimeType = (string) (File::mimeType($source) ?: 'application/octet-stream');

        $width = null;
        $height = null;
        if (str_starts_with($mimeType, 'image/') && $extension !== 'svg') {
            $dimensions = @getimagesize($source);
            if (is_array($dimensions)) {
                $width = (int) $dimensions[0];
                $height = (int) $dimensions[1];
            }
        }

        Storage::disk($disk)->put("{$directory}/{$filename}", File::get($source));

        $media = Media::create([
            'user_id' => null,
            'vendor_id' => $vendorId,
            'disk' => $disk,
            'directory' => $directory,
            'filename' => $filename,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size' => $size,
            'width' => $width,
            'height' => $height,
        ]);

        if (str_starts_with($mimeType, 'image/') && $extension !== 'svg') {
            GenerateMediaConversions::dispatch($media->id);
        }

        return $media->fresh() ?? $media;
    }
}
