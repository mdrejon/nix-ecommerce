<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\LoginResponse;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\Settings\SsoConfigLoader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class SocialAuthController extends Controller
{
    public function __construct(protected SsoConfigLoader $ssoConfig) {}

    public function redirect(string $provider): SymfonyRedirectResponse
    {
        abort_unless($this->ssoConfig->isEnabled($provider), 404);

        $this->ssoConfig->apply($provider);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless($this->ssoConfig->isEnabled($provider), 404);

        $this->ssoConfig->apply($provider);

        $socialUser = Socialite::driver($provider)->user();
        $providerUserId = (string) $socialUser->getId();
        $email = $socialUser->getEmail() ? strtolower(trim((string) $socialUser->getEmail())) : null;

        $user = DB::transaction(function () use ($provider, $providerUserId, $socialUser, $email): ?User {
            $account = SocialAccount::query()
                ->where('provider', $provider)
                ->where('provider_user_id', $providerUserId)
                ->first();

            if ($account !== null) {
                $account->update(['token' => $socialUser->token ?? null]);

                return $account->user;
            }

            if ($email !== null) {
                $existing = User::query()->where('email', $email)->first();

                if ($existing !== null) {
                    if (! $existing->hasVerifiedEmail()) {
                        return null;
                    }

                    SocialAccount::query()->create([
                        'user_id' => $existing->id,
                        'provider' => $provider,
                        'provider_user_id' => $providerUserId,
                        'token' => $socialUser->token ?? null,
                    ]);

                    return $existing;
                }
            }

            $created = User::query()->create([
                'name' => (string) ($socialUser->getName() ?: $socialUser->getNickname() ?: 'Customer'),
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'status' => UserStatus::Active,
                'email_verified_at' => $email !== null ? now() : null,
            ]);

            $created->assignRole('customer');

            SocialAccount::query()->create([
                'user_id' => $created->id,
                'provider' => $provider,
                'provider_user_id' => $providerUserId,
                'token' => $socialUser->token ?? null,
            ]);

            return $created;
        });

        if ($user === null) {
            return redirect()->route('login')->withErrors([
                'email' => 'Please verify your existing account email before linking social login.',
            ]);
        }

        if ($user->status !== UserStatus::Active) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your account is not active.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->saveQuietly();

        if (LoginResponse::hasPanel($user)) {
            return LoginResponse::redirectFor($request, $user);
        }

        return redirect()->intended('/');
    }
}
