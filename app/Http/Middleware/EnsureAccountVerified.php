<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $requireVerification = (bool) setting('account.require_verified_email', false);

        if ($requireVerification && $request->user() !== null && ! $request->user()->hasVerifiedEmail()) {
            return $request->expectsJson()
                ? abort(403, __('Your email address is not verified.'))
                : Redirect::guest(URL::route('verification.notice'));
        }

        return $next($request);
    }
}
