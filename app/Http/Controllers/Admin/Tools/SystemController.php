<?php

namespace App\Http\Controllers\Admin\Tools;

use App\Http\Controllers\Controller;
use App\Services\Access\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

class SystemController extends Controller
{
    public function __construct(protected ActivityLogger $activity) {}

    public function info(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.view')), 403);

        $extensions = ['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'curl', 'gd', 'intl', 'zip', 'json', 'fileinfo'];
        $extensionStates = [];
        foreach ($extensions as $ext) {
            $extensionStates[$ext] = extension_loaded($ext);
        }

        $dirs = [
            'storage' => storage_path(),
            'storage/logs' => storage_path('logs'),
            'storage/framework' => storage_path('framework'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];

        $writableDirs = [];
        foreach ($dirs as $label => $path) {
            $writableDirs[$label] = is_dir($path) && is_writable($path);
        }

        $dbDriver = (string) config('database.default');
        $dbVersion = 'unknown';
        try {
            $pdo = DB::connection()->getPdo();
            $dbVersion = (string) $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
        } catch (Throwable) {
            // DB may be offline
        }

        return Inertia::render('Admin/Tools/SystemInfo', [
            'info' => [
                'app_name' => (string) config('app.name'),
                'app_version' => (string) config('app.version', '1.0.0'),
                'app_env' => (string) config('app.env'),
                'app_debug' => (bool) config('app.debug'),
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'db_driver' => $dbDriver,
                'db_version' => $dbVersion,
                'cache_driver' => (string) config('cache.default'),
                'queue_driver' => (string) config('queue.default'),
                'session_driver' => (string) config('session.driver'),
                'timezone' => (string) config('app.timezone'),
                'locale' => app()->getLocale(),
                'extensions' => $extensionStates,
                'writable_dirs' => $writableDirs,
                'storage_bytes' => $this->directorySize(storage_path('app')),
                'scheduler_heartbeat' => Cache::get('scheduler.last_heartbeat'),
            ],
            'can' => [
                'clear_cache' => $user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.cache'),
            ],
        ]);
    }

    public function clearCache(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.cache')), 403);

        $validated = $request->validate([
            'target' => ['nullable', 'string', 'in:all,app,config,route,view'],
        ]);

        $target = (string) ($validated['target'] ?? 'all');

        match ($target) {
            'app' => Artisan::call('cache:clear'),
            'config' => Artisan::call('config:clear'),
            'route' => Artisan::call('route:clear'),
            'view' => Artisan::call('view:clear'),
            default => Artisan::call('optimize:clear'),
        };

        $this->activity->log('cache_cleared', null, ['target' => $target], (int) $user->id);

        return back()->with('success', __('Cleared :target cache.', ['target' => $target]));
    }

    public function updateView(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.view')), 403);

        return Inertia::render('Admin/Tools/SystemUpdate', [
            'current_version' => (string) config('app.version', '1.0.0'),
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
        ]);
    }

    public function versionCheck(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.view')), 403);

        return response()->json([
            'version' => (string) config('app.version', '1.0.0'),
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
        ]);
    }

    protected function directorySize(string $path): int
    {
        if (! is_dir($path)) {
            return 0;
        }

        $bytes = 0;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile()) {
                $bytes += (int) $file->getSize();
            }
        }

        return $bytes;
    }
}
