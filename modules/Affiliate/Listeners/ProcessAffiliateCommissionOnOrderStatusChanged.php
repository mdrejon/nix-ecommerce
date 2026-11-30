<?php

namespace Modules\Affiliate\Listeners;

use App\Enums\AffiliateReferralStatus;
use App\Enums\OrderStatusType;
use App\Events\Orders\OrderStatusChanged;
use App\Support\Settings\SettingsRepository;
use Modules\Affiliate\Models\AffiliateReferral;
use Modules\Affiliate\Services\AffiliateService;

class ProcessAffiliateCommissionOnOrderStatusChanged
{
    public function __construct(
        protected AffiliateService $affiliates,
        protected SettingsRepository $settings,
    ) {}

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order->fresh('status');
        if ($order === null || $order->status === null) {
            return;
        }

        $referral = AffiliateReferral::query()->where('order_id', $order->id)->first();
        if ($referral === null || $referral->status !== AffiliateReferralStatus::Pending) {
            return;
        }

        $orderType = $order->status->type;

        if (in_array($orderType, [OrderStatusType::Cancelled, OrderStatusType::Failed, OrderStatusType::Refunded], true)) {
            $this->affiliates->rejectReferral($referral);

            return;
        }

        if (in_array($orderType, [OrderStatusType::Delivered, OrderStatusType::Completed], true)) {
            if ((bool) $this->settings->get('affiliate.auto_pay_on_complete', true)) {
                $this->affiliates->approveAndPay($referral);
            }
        }
    }
}
