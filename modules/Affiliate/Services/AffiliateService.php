<?php

namespace Modules\Affiliate\Services;

use App\Enums\AffiliateReferralStatus;
use App\Enums\AffiliateStatus;
use App\Enums\TransactionType;
use App\Models\Order;
use App\Models\User;
use App\Services\Finance\WalletService;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Affiliate\Models\Affiliate;
use Modules\Affiliate\Models\AffiliateClick;
use Modules\Affiliate\Models\AffiliateReferral;

class AffiliateService
{
    public const COOKIE_NAME = 'nix_affiliate_ref';

    public function __construct(
        protected SettingsRepository $settings,
        protected WalletService $wallets,
    ) {}

    public function apply(User $user, ?string $preferredCode = null): Affiliate
    {
        $existing = Affiliate::query()->where('user_id', $user->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $code = $preferredCode !== null && trim($preferredCode) !== ''
            ? Str::upper(Str::slug($preferredCode, ''))
            : $this->generateUniqueCode($user->name);

        if (Affiliate::query()->where('code', $code)->exists()) {
            throw ValidationException::withMessages([
                'code' => __('This affiliate code is already taken.'),
            ]);
        }

        $autoApprove = (bool) $this->settings->get('affiliate.auto_approve_signup', false);

        $affiliate = Affiliate::query()->create([
            'user_id' => $user->id,
            'code' => mb_substr($code, 0, 30),
            'commission_rate' => null,
            'status' => $autoApprove ? AffiliateStatus::Active : AffiliateStatus::Pending,
        ]);

        $this->wallets->walletFor($user);

        return $affiliate;
    }

    public function recordClick(string $code, string $ip, string $landingUrl, ?string $referrer = null): ?AffiliateClick
    {
        $affiliate = Affiliate::query()->active()->where('code', Str::upper(trim($code)))->first();
        if ($affiliate === null) {
            return null;
        }

        return AffiliateClick::query()->create([
            'affiliate_id' => $affiliate->id,
            'ip' => mb_substr($ip, 0, 45),
            'landing_url' => mb_substr($landingUrl, 0, 500),
            'referrer' => $referrer !== null ? mb_substr($referrer, 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    public function attributeOrder(Order $order, ?string $code): ?AffiliateReferral
    {
        $cleanCode = Str::upper(trim((string) $code));
        if ($cleanCode === '') {
            return null;
        }

        if (AffiliateReferral::query()->where('order_id', $order->id)->exists()) {
            return null;
        }

        $affiliate = Affiliate::query()->active()->where('code', $cleanCode)->first();
        if ($affiliate === null || (int) $affiliate->user_id === (int) $order->user_id) {
            return null;
        }

        $orderAmount = round(max(0.0, (float) $order->subtotal - (float) $order->discount_total), 2);
        if ($orderAmount <= 0) {
            return null;
        }

        $rate = $affiliate->commission_rate !== null
            ? (float) $affiliate->commission_rate
            : (float) $this->settings->get('affiliate.default_commission_rate', 5);

        $commission = round($orderAmount * ($rate / 100), 2);

        return AffiliateReferral::query()->create([
            'affiliate_id' => $affiliate->id,
            'order_id' => $order->id,
            'order_amount' => $orderAmount,
            'commission' => $commission,
            'status' => AffiliateReferralStatus::Pending,
        ]);
    }

    public function approveAndPay(AffiliateReferral $referral, ?User $actor = null): AffiliateReferral
    {
        return DB::transaction(function () use ($referral, $actor): AffiliateReferral {
            $locked = AffiliateReferral::query()
                ->where('id', $referral->id)
                ->with(['affiliate.user', 'order'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === AffiliateReferralStatus::Paid) {
                return $locked;
            }

            if ($locked->status === AffiliateReferralStatus::Rejected) {
                throw ValidationException::withMessages([
                    'status' => __('Rejected referral cannot be approved.'),
                ]);
            }

            $user = $locked->affiliate?->user;
            if ($user !== null && (float) $locked->commission > 0) {
                $this->wallets->credit(
                    owner: $user,
                    amount: (float) $locked->commission,
                    type: TransactionType::AffiliateCommission,
                    description: __('Affiliate commission for order :number', [
                        'number' => $locked->order?->number ?? (string) $locked->order_id,
                    ]),
                    reference: $locked,
                    actor: $actor,
                );
            }

            $locked->forceFill(['status' => AffiliateReferralStatus::Paid])->save();

            return $locked->fresh(['affiliate.user', 'order']);
        });
    }

    public function rejectReferral(AffiliateReferral $referral): AffiliateReferral
    {
        return DB::transaction(function () use ($referral): AffiliateReferral {
            $locked = AffiliateReferral::query()->where('id', $referral->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === AffiliateReferralStatus::Paid) {
                throw ValidationException::withMessages([
                    'status' => __('Paid referral cannot be rejected.'),
                ]);
            }

            $locked->forceFill(['status' => AffiliateReferralStatus::Rejected])->save();

            return $locked;
        });
    }

    protected function generateUniqueCode(string $name): string
    {
        $prefix = Str::upper(Str::slug(mb_substr($name, 0, 6), '')) ?: 'AFF';
        do {
            $code = mb_substr($prefix, 0, 8).Str::upper(Str::random(5));
        } while (Affiliate::query()->where('code', $code)->exists());

        return $code;
    }
}
