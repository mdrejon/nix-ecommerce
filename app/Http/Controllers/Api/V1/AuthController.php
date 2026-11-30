<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Access\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function token(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'identifier' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $identifier = trim((string) ($validated['identifier'] ?? $validated['email'] ?? $validated['phone'] ?? ''));

        if ($identifier === '') {
            throw ValidationException::withMessages([
                'email' => [__('Email or phone number is required.')],
            ]);
        }

        $user = User::query()
            ->where('email', strtolower($identifier))
            ->orWhere('phone', $identifier)
            ->first();

        if ($user === null || ! Hash::check((string) $validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('The provided credentials are incorrect.')],
            ]);
        }

        if (in_array($user->status, [UserStatus::Banned, UserStatus::Inactive], true)) {
            throw ValidationException::withMessages([
                'email' => [__('Your account has been suspended or deactivated.')],
            ]);
        }

        $tokenName = trim((string) ($validated['device_name'] ?? '')) ?: 'mobile-app';
        $plainTextToken = $user->createToken($tokenName, ['*'])->plainTextToken;

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        return response()->json([
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve($request),
        ], 201);
    }

    public function revoke(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => __('Token revoked.'),
        ]);
    }
}
