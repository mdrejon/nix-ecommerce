<?php

namespace App\Http\Controllers\Admin\Access;

use App\Http\Controllers\Controller;
use App\Models\Impersonation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor === null || ! $actor->can('users.impersonate')) {
            abort(403);
        }

        if ($actor->id === $user->id || $user->isAdmin()) {
            abort(403, 'You cannot impersonate yourself or another admin.');
        }

        $record = Impersonation::query()->create([
            'impersonator_id' => $actor->id,
            'impersonated_id' => $user->id,
            'started_at' => now(),
            'ip' => $request->ip(),
        ]);

        $request->session()->put('impersonator_id', $actor->id);
        $request->session()->put('impersonation_id', $record->id);

        Auth::login($user);

        if ($user->isVendor()) {
            return redirect()->route('vendor.dashboard');
        }

        return redirect('/');
    }

    public function leave(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        $impersonationId = $request->session()->pull('impersonation_id');

        if (! $impersonatorId) {
            return redirect('/');
        }

        if ($impersonationId) {
            Impersonation::query()
                ->where('id', (int) $impersonationId)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);
        }

        $admin = User::query()->findOrFail((int) $impersonatorId);
        Auth::login($admin);

        return redirect()->route('admin.users.index')->with('success', 'Stopped impersonation.');
    }
}
