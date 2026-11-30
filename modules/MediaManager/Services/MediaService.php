<?php

namespace Modules\MediaManager\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\MediaManager\Jobs\GenerateMediaConversions;
use Modules\MediaManager\Models\Media;

class MediaService
{
    /** @var array<int, string> */
    public const array ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'pdf', 'zip'];

    /**
     * Validate, store, and dispatch conversion jobs for an uploaded file.
     */
    public function store(
        UploadedFile $file,
        ?int $vendorId = null,
        ?int $userId = null,
        string $disk = 'public',
    ): Media {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'file' => [__('Unsupported file type [:ext].', ['ext' => $extension])],
            ]);
        }

        $maxKb = (int) setting('media.max_upload_kb', 5120);
        $sizeBytes = (int) $file->getSize();

        if ($sizeBytes > ($maxKb * 1024)) {
            throw ValidationException::withMessages([
                'file' => [__('File size exceeds maximum allowed :kb KB.', ['kb' => $maxKb])],
            ]);
        }

        $directory = 'uploads/'.now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$extension;
        $mimeType = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');

        $width = null;
        $height = null;

        if (str_starts_with($mimeType, 'image/') && $extension !== 'svg') {
            $dimensions = @getimagesize($file->getRealPath());
            if (is_array($dimensions)) {
                $width = (int) $dimensions[0];
                $height = (int) $dimensions[1];
            }
        }

        Storage::disk($disk)->putFileAs($directory, $file, $filename);

        $media = Media::create([
            'user_id' => $userId ?? auth()->id(),
            'vendor_id' => $vendorId,
            'disk' => $disk,
            'directory' => $directory,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size' => $sizeBytes,
            'width' => $width,
            'height' => $height,
        ]);

        if (str_starts_with($mimeType, 'image/') && $extension !== 'svg') {
            GenerateMediaConversions::dispatch($media->id);
        }

        return $media->fresh() ?? $media;
    }

    /**
     * Delete a media record and its files. Blocks if attached unless $force is true.
     */
    public function delete(Media $media, bool $force = false): void
    {
        if ($media->isAttached()) {
            if (! $force) {
                throw ValidationException::withMessages([
                    'media' => [__('This media file is attached to existing records and cannot be deleted.')],
                ]);
            }

            $this->detachAllReferences($media);
        }

        $disk = Storage::disk($media->disk);
        $disk->delete($media->relativePath());

        foreach ($media->conversions ?? [] as $conversionFile) {
            if (is_string($conversionFile) && $conversionFile !== '') {
                $disk->delete($media->relativePath($conversionFile));
            }
        }

        $media->forceDelete();
    }

    protected function detachAllReferences(Media $media): void
    {
        DB::table('mediables')->where('media_id', $media->id)->delete();

        foreach (Media::referenceColumns() as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                DB::table($table)->where($column, $media->id)->update([$column => null]);
            }
        }
    }
}
