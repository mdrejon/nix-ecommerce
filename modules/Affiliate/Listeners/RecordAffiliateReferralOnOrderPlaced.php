<?php

namespace Modules\Affiliate\Listeners;

use App\Events\Orders\OrderPlaced;
use Modules\Affiliate\Services\AffiliateService;

class RecordAffiliateReferralOnOrderPlaced
{
    public function __construct(protected AffiliateService $affiliates) {}

    public function handle(OrderPlaced $event): void
    {
        $request = request();
        $code = $request->cookie(AffiliateService::COOKIE_NAME)
            ?? ($request->hasSession() ? $request->session()->get(AffiliateService::COOKIE_NAME) : null);

        if (is_string($code) && $code !== '') {
            $this->affiliates->attributeOrder($event->order, $code);
        }
    }
}
