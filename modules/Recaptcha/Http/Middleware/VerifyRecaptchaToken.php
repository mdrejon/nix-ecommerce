<?php

namespace Modules\Recaptcha\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Recaptcha\Services\RecaptchaVerifier;
use Symfony\Component\HttpFoundation\Response;

class VerifyRecaptchaToken
{
    /** @var array<string, string> */
    protected const ROUTE_FORM_MAP = [
        'login' => 'login',
        'login.store' => 'login',
        'admin.login.store' => 'login',
        'register' => 'register',
        'register.store' => 'register',
        'seller.signup.store' => 'seller_signup',
        'forms.submit' => 'contact',
    ];

    public function __construct(protected RecaptchaVerifier $verifier) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $formKey = $this->resolveFormKey($request);
        if ($formKey === null || ! $this->verifier->isProtectedForm($formKey)) {
            return $next($request);
        }

        $token = $request->input('g-recaptcha-response')
            ?? $request->input('recaptcha_token')
            ?? $request->header('X-Recaptcha-Token');

        $result = $this->verifier->verify(is_string($token) ? $token : null, $request->ip());

        if (! $result['ok']) {
            $message = $result['reason'] === 'missing_token'
                ? __('reCAPTCHA verification token is required.')
                : __('reCAPTCHA verification failed. Please try again.');

            throw ValidationException::withMessages([
                'recaptcha_token' => [$message],
            ]);
        }

        return $next($request);
    }

    protected function resolveFormKey(Request $request): ?string
    {
        $routeName = (string) ($request->route()?->getName() ?? '');

        if ($routeName !== '' && isset(self::ROUTE_FORM_MAP[$routeName])) {
            return self::ROUTE_FORM_MAP[$routeName];
        }

        $path = trim($request->path(), '/');

        return match (true) {
            $path === 'login', $path === 'admin/login' => 'login',
            $path === 'register' => 'register',
            $path === 'seller/sign-up' => 'seller_signup',
            str_starts_with($path, 'forms/') => 'contact',
            default => null,
        };
    }
}
