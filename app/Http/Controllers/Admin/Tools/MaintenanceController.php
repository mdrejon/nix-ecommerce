<?php

namespace App\Http\Controllers\Admin\Tools;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Access\ActivityLogger;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * "Migration & Settings" page: super admins can clear every cache and run new database migrations
 * from the browser (useful on shared hosting without SSH).
 */
class MaintenanceController extends Controller
{
    public function __construct(
        protected Migrator $migrator,
        protected ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorizeSuperAdmin($request);

        return Inertia::render('Admin/Tools/Maintenance', [
            'migrations' => $this->migrationStatus(),
            'last_output' => $request->session()->get('maintenance_output'),
            'environment' => [
                'app_env' => (string) config('app.env'),
                'cache_driver' => (string) config('cache.default'),
                'config_cached' => app()->configurationIsCached(),
                'routes_cached' => app()->routesAreCached(),
            ],
        ]);
    }

    public function clearCache(Request $request): RedirectResponse
    {
        $user = $this->authorizeSuperAdmin($request);

        try {
            Artisan::call('optimize:clear');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', __('Could not clear the cache: :message', ['message' => $exception->getMessage()]));
        }

        $this->activity->log('cache_cleared', null, ['target' => 'all'], (int) $user->id);

        return back()
            ->with('success', __('All caches cleared.'))
            ->with('maintenance_output', trim(Artisan::output()));
    }

    public function migrate(Request $request): RedirectResponse
    {
        $user = $this->authorizeSuperAdmin($request);

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->with('error', __('Migration failed: :message', ['message' => $exception->getMessage()]))
                ->with('maintenance_output', trim(Artisan::output()));
        }

        $output = trim(Artisan::output());
        $this->activity->log('migrations_ran', null, ['output' => mb_substr($output, 0, 2000)], (int) $user->id);

        return back()
            ->with('success', __('Database migrations completed.'))
            ->with('maintenance_output', $output);
    }

    protected function authorizeSuperAdmin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user !== null && $user->hasRole('super-admin'), 403);

        return $user;
    }

    /**
     * @return array{installed: bool, ran: int, pending: list<string>}
     */
    protected function migrationStatus(): array
    {
        if (! $this->migrator->repositoryExists()) {
            return ['installed' => false, 'ran' => 0, 'pending' => []];
        }

        $files = $this->migrator->getMigrationFiles(
            array_merge([database_path('migrations')], $this->migrator->paths()),
        );
        $ran = $this->migrator->getRepository()->getRan();

        return [
            'installed' => true,
            'ran' => count($ran),
            'pending' => array_values(array_diff(array_keys($files), $ran)),
        ];
    }
}
