<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\PasswordUpdateRequest;
use App\Http\Requests\Admin\Settings\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Admin/Settings/Profile', [
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'designation' => $user->designation,
                'gender' => $user->gender?->value,
                'birthday' => $user->birthday?->format('Y-m-d'),
                'avatar_id' => $user->avatar_id,
                'locale' => $user->locale,
            ],
            'genders' => Gender::options(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($user->email !== $data['email']) {
            $user->email_verified_at = null;
        }

        $user->fill($data)->save();

        return back()->with('success', 'Profile updated.');
    }

    public function editPassword(): Response
    {
        return Inertia::render('Admin/Settings/Password');
    }

    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make((string) $request->validated('password')),
        ]);

        return back()->with('success', 'Password updated.');
    }
}
