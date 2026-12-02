<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves files of the "public" disk at /storage/{path} when the web server cannot serve them
 * directly — i.e. the `public/storage` symlink is missing (shared hosting without
 * `php artisan storage:link`) or the document root is the project root. When the symlink
 * exists, the web server answers these URLs itself and this controller is never reached.
 */
class PublicStorageController extends Controller
{
    public function __invoke(string $path): BinaryFileResponse
    {
        $disk = Storage::disk('public');

        try {
            abort_unless($disk->fileExists($path), 404);
        } catch (PathTraversalDetected) {
            abort(404);
        }

        return response()->file($disk->path($path), [
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
            // Uploaded HTML/SVG must never run as a page on this origin.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
