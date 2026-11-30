<?php

namespace App\Http\Controllers\Admin\Access;

use App\Enums\Panel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Access\RoleRequest;
use App\Http\Resources\Access\RoleResource;
use App\Models\Role;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Roles/Index', [
            'roles' => RoleResource::collection($roles),
            'permissionGroups' => $this->groupedPermissions(),
            'panels' => Panel::options(),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $role = Role::query()->create([
            'name' => $data['name'],
            'display_name' => $data['display_name'],
            'guard_name' => 'web',
            'panel' => $data['panel'],
            'is_system' => false,
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('success', 'Role created.');
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        if ($role->name === 'super-admin') {
            return back()->withErrors([
                'role' => 'The super-admin role cannot be modified.',
            ]);
        }

        $data = $request->validated();

        $role->update([
            'name' => $role->is_system ? $role->name : $data['name'],
            'display_name' => $data['display_name'],
            'panel' => $role->is_system ? $role->panel : $data['panel'],
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('success', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->withErrors([
                'role' => 'System roles cannot be deleted.',
            ]);
        }

        $this->authorize('delete', $role);

        $role->delete();

        return back()->with('success', 'Role deleted.');
    }

    /**
     * @return array<string, list<string>>
     */
    protected function groupedPermissions(): array
    {
        $grouped = [];

        foreach (Permissions::all() as $permission) {
            $area = str_contains($permission, '.')
                ? explode('.', $permission, 2)[0]
                : 'general';

            if ($area === 'vendor') {
                $parts = explode('.', $permission);
                $area = isset($parts[1]) ? "vendor.{$parts[1]}" : 'vendor';
            }

            $grouped[$area][] = $permission;
        }

        return $grouped;
    }
}
