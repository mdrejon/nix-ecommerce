<?php

namespace App\Http\Middleware;

use App\Support\Settings\SharedSettingsBuilder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleAndCurrency
{
    public function __construct(protected SharedSettingsBuilder $sharedSettings) {}

    /**
     * Resolve and apply the active request locale from session or default language.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->sharedSettings->resolveLocale($request);

        app()->setLocale($locale['code']);

        return $next($request);
    }
}
