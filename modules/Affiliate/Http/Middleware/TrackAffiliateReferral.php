<?php

namespace Modules\Affiliate\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Modules\Affiliate\Services\AffiliateService;
use Symfony\Component\HttpFoundation\Response;

class TrackAffiliateReferral
{
    public function __construct(protected AffiliateService $affiliates) {}

    public function handle(Request $request, Closure $next): Response
    {
        $ref = trim((string) $request->query('ref', ''));

        if ($ref !== '' && $request->isMethod('GET')) {
            $click = $this->affiliates->recordClick(
                code: $ref,
                ip: (string) ($request->ip() ?? '127.0.0.1'),
                landingUrl: $request->fullUrl(),
                referrer: $request->headers->get('referer'),
            );

            if ($click !== null) {
                $days = max(1, (int) setting('affiliate.cookie_days', 30));
                $upperCode = strtoupper($ref);
                Cookie::queue(AffiliateService::COOKIE_NAME, $upperCode, $days * 1440);
                if ($request->hasSession()) {
                    $request->session()->put(AffiliateService::COOKIE_NAME, $upperCode);
                }
            }
        }

        return $next($request);
    }
}
