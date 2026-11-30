<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false], 200);
        }

        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null && $user->isAdmin()) {
            return redirect()->intended('/admin/dashboard');
        }

        if ($user !== null && $user->isVendor()) {
            return redirect()->intended('/vendor/dashboard');
        }

        return redirect()->intended('/account');
    }
}
