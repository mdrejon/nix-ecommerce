<?php

namespace App\Http\Controllers\Admin\Tools;

use App\Http\Controllers\Controller;
use App\Services\Access\ActivityLogger;
use App\Support\Modules\ModuleManager;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AddonController extends Controller
{
    public function __construct(
        protected ModuleManager $modules,
        protected ActivityLogger $activity,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.view')), 403);

        $list = $this->modules->all()->map(fn (array $module): array => [
            'name' => $module['name'],
            'alias' => $module['alias'] ?? strtolower((string) $module['name']),
            'description' => $module['description'] ?? '',
            'version' => $module['version'] ?? '1.0.0',
            'type' => $module['type'] ?? 'feature',
            'required' => (bool) ($module['required'] ?? false),
            'requires' => $module['requires'] ?? [],
            'enabled' => (bool) ($module['enabled'] ?? false),
        ])->values()->all();

        $canEdit = $user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.edit');

        return Inertia::render('Admin/Tools/Addons', [
            'modules' => $list,
            'can' => [
                'edit' => $canEdit,
            ],
        ]);
    }

    public function enable(Request $request, string $module): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.edit')), 403);

        $found = $this->modules->find($module);
        abort_if($found === null, 404);

        try {
            $this->modules->enable($found['name']);

            if (Schema::hasTable('migrations')) {
                Artisan::call('migrate', ['--force' => true]);
            }

            if (Schema::hasTable('permissions')) {
                Permissions::syncToDatabase('web');
            }
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->activity->log('module_enabled', null, ['module' => $found['name']], (int) $user->id);

        return back()->with('success', __('Module :name enabled.', ['name' => $found['name']]));
    }

    public function disable(Request $request, string $module): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->hasAnyRole(['super-admin', 'admin']) || $user->can('tools.edit')), 403);

        $found = $this->modules->find($module);
        abort_if($found === null, 404);

        try {
            $this->modules->disable($found['name']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->activity->log('module_disabled', null, ['module' => $found['name']], (int) $user->id);

        return back()->with('success', __('Module :name disabled.', ['name' => $found['name']]));
    }
}
