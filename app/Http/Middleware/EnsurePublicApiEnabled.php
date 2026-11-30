<?php

namespace App\Http\Middleware;

use App\Support\Settings\SettingsRepository;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePublicApiEnabled
{
    public function __construct(protected SettingsRepository $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) $this->settings->get('api.enabled', false)) {
            return response()->json([
                'message' => __('Public API is currently disabled.'),
            ], 404);
        }

        return $next($request);
    }
}
