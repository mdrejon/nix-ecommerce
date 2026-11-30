<?php

namespace App\Http\Controllers\Admin\Access;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Access\StoreUserRequest;
use App\Http\Requests\Admin\Access\UpdateUserRequest;
use App\Http\Resources\Access\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\ActivityLogger;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(protected ActivityLogger $activityLogger) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $users = TableQuery::for(User::query()->with('roles:id,name,display_name,panel'), $request)
            ->search(['name', 'email', 'phone'])
            ->filters([
                'status' => 'status',
                'role' => fn ($query, $value) => $query->whereHas('roles', fn ($q) => $q->where('name', $value)),
            ])
            ->sortable(['id', 'name', 'email', 'status', 'last_login_at', 'created_at'], 'created_at', 'desc')
            ->paginate();

        return Inertia::render('Admin/Users/Index', [
            'items' => UserResource::collection($users),
            'filters' => $request->only(['search', 'filter']),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'display_name', 'panel']),
            'statuses' => UserStatus::options(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('Admin/Users/Create', [
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'display_name', 'panel']),
            'statuses' => UserStatus::options(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make((string) $data['password']),
                'status' => $data['status'],
                'designation' => $data['designation'] ?? null,
                'avatar_id' => $data['avatar_id'] ?? null,
            ]);

            $roles = Role::query()->whereIn('id', $data['roles'])->get();
            $user->syncRoles($roles);

            return $user;
        });

        $this->activityLogger->log('user.created', $user, ['roles' => $data['roles']]);

        return redirect()->route('admin.users.index')->with('success', 'User created.');
    }

    public function edit(User $user): Response
    {
        $this->authorize('update', $user);

        $user->load('roles:id,name,display_name,panel');

        return Inertia::render('Admin/Users/Edit', [
            'user' => new UserResource($user),
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'display_name', 'panel']),
            'statuses' => UserStatus::options(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $roles = Role::query()->whereIn('id', $data['roles'])->get();

        if ($user->hasRole('super-admin') && ! $roles->contains('name', 'super-admin')) {
            if ($this->superAdminCount() <= 1) {
                return back()->withErrors([
                    'roles' => 'The last super-admin cannot lose the super-admin role.',
                ]);
            }
        }

        DB::transaction(function () use ($user, $data, $roles): void {
            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'],
                'designation' => $data['designation'] ?? null,
                'avatar_id' => $data['avatar_id'] ?? null,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make((string) $data['password']);
            }

            $user->update($payload);
            $user->syncRoles($roles);
        });

        $this->activityLogger->log('user.updated', $user, ['roles' => $data['roles']]);

        return back()->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        $this->authorize('delete', $user);

        if ($user->hasRole('super-admin') && $this->superAdminCount() <= 1) {
            return back()->withErrors([
                'user' => 'The last super-admin cannot be deleted.',
            ]);
        }

        $user->delete();

        $this->activityLogger->log('user.deleted', $user);

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    protected function superAdminCount(): int
    {
        return User::query()->role('super-admin')->count();
    }
}
