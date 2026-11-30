<?php

namespace Modules\Subscription\Services;

use App\Contracts\SubscriptionGuard;
use App\Enums\SubscriptionInterval;
use App\Enums\VendorSubscriptionStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentResult;
use App\Support\Settings\SettingsRepository;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Subscription\Models\SubscriptionPlan;
use Modules\Subscription\Models\VendorSubscription;

class SubscriptionService implements SubscriptionGuard
{
    public function __construct(
        protected SettingsRepository $settings,
        protected PaymentManager $payments,
    ) {}

    public function gracePeriodDays(): int
    {
        return max(0, (int) $this->settings->get('subscription.grace_period_days', 3));
    }

    public function isRequiredForAllVendors(): bool
    {
        return (bool) $this->settings->get('subscription.require_subscription', false);
    }

    public function createPlan(array $data): SubscriptionPlan
    {
        return SubscriptionPlan::query()->create($data);
    }

    public function updatePlan(SubscriptionPlan $plan, array $data): SubscriptionPlan
    {
        $plan->update($data);

        return $plan->fresh();
    }

    public function deletePlan(SubscriptionPlan $plan): void
    {
        $hasSubscribers = VendorSubscription::query()->where('plan_id', $plan->id)->exists();
        if ($hasSubscribers) {
            throw ValidationException::withMessages([
                'plan' => __('Cannot delete a plan that already has vendor subscriptions. Deactivate it instead.'),
            ]);
        }

        $plan->delete();
    }

    protected function resolveVendorId(int|object $vendor): int
    {
        return is_int($vendor) ? $vendor : (int) $vendor->id;
    }

    public function activeForVendor(int|object $vendor, ?CarbonInterface $now = null): ?VendorSubscription
    {
        $vendorId = $this->resolveVendorId($vendor);
        $now ??= now();
        $graceDays = $this->gracePeriodDays();

        $candidates = VendorSubscription::query()
            ->with('plan')
            ->where('vendor_id', $vendorId)
            ->whereIn('status', [
                VendorSubscriptionStatus::Active->value,
                VendorSubscriptionStatus::GracePeriod->value,
            ])
            ->orderByDesc('id')
            ->get();

        foreach ($candidates as $sub) {
            if ($sub->isAccessible($graceDays, $now)) {
                return $sub;
            }
        }

        return null;
    }

    public function latestForVendor(int|object $vendor): ?VendorSubscription
    {
        return VendorSubscription::query()
            ->with(['plan', 'payment'])
            ->where('vendor_id', $this->resolveVendorId($vendor))
            ->orderByDesc('id')
            ->first();
    }

    public function assertCanCreateProduct(int|object $vendor): void
    {
        $vendorId = $this->resolveVendorId($vendor);

        $hasAnySubscription = VendorSubscription::query()
            ->where('vendor_id', $vendorId)
            ->exists();

        if (! $hasAnySubscription && ! $this->isRequiredForAllVendors()) {
            return;
        }

        $active = $this->activeForVendor($vendorId);

        if ($active === null) {
            throw ValidationException::withMessages([
                'subscription' => __('Your vendor subscription plan has expired or is inactive. Please renew a plan to add products.'),
            ]);
        }

        $limit = $active->plan?->product_limit;
        if ($limit !== null) {
            $currentCount = Product::query()->where('vendor_id', $vendorId)->count();
            if ($currentCount >= (int) $limit) {
                throw ValidationException::withMessages([
                    'subscription' => __('Your current plan limits your catalog to :limit products. Upgrade your plan to add more.', [
                        'limit' => (int) $limit,
                    ]),
                ]);
            }
        }
    }

    public function commissionRateOverride(int|object $vendor): ?float
    {
        $active = $this->activeForVendor($vendor);
        if ($active === null || $active->plan === null || $active->plan->commission_rate === null) {
            return null;
        }

        return (float) $active->plan->commission_rate;
    }

    /**
     * Subscribe a vendor to a plan and initiate payment through an active payment gateway when price > 0.
     *
     * @return array{subscription: VendorSubscription, payment: ?Payment, result: ?PaymentResult}
     */
    public function subscribe(
        Vendor $vendor,
        User $user,
        SubscriptionPlan $plan,
        ?string $gatewayCode = null,
    ): array {
        if (! $plan->is_active) {
            throw ValidationException::withMessages([
                'plan_id' => __('This subscription plan is currently unavailable.'),
            ]);
        }

        $price = round((float) $plan->price, 2);

        if ($price <= 0.0) {
            $subscription = DB::transaction(fn (): VendorSubscription => $this->createActivatedSubscription($vendor, $plan));

            return [
                'subscription' => $subscription->fresh(['plan', 'payment']),
                'payment' => null,
                'result' => null,
            ];
        }

        $code = trim((string) $gatewayCode);
        if ($code === '') {
            throw ValidationException::withMessages([
                'payment_method' => __('Please select a payment gateway for this paid plan.'),
            ]);
        }

        $currency = strtoupper((string) $this->settings->get('general.default_currency', config('nix.default_currency', 'BDT')));
        $referenceNumber = 'SUB-'.$vendor->id.'-'.now()->format('YmdHis').'-'.$plan->id;

        $initiated = $this->payments->initiateStandalone(
            user: $user,
            code: $code,
            amount: $price,
            currency: $currency,
            referenceNumber: $referenceNumber,
            payload: [
                'purpose' => 'vendor_subscription',
                'vendor_id' => $vendor->id,
                'plan_id' => $plan->id,
                'redirect_after_callback' => route('vendor.subscription.index'),
            ],
        );

        /** @var Payment $payment */
        $payment = $initiated['payment'];
        /** @var PaymentResult $result */
        $result = $initiated['result'];

        $subscription = DB::transaction(function () use ($vendor, $plan, $payment): VendorSubscription {
            return VendorSubscription::query()->create([
                'vendor_id' => $vendor->id,
                'plan_id' => $plan->id,
                'starts_at' => now(),
                'ends_at' => $this->resolveEndsAt($plan, now()),
                'status' => VendorSubscriptionStatus::Pending,
                'payment_id' => $payment->id,
            ]);
        });

        if ($result->isCompleted()) {
            $activated = $this->activateFromPayment($payment);
            if ($activated !== null) {
                $subscription = $activated;
            }
        }

        return [
            'subscription' => $subscription->fresh(['plan', 'payment']),
            'payment' => $payment->fresh(),
            'result' => $result,
        ];
    }

    public function activateFromPayment(Payment $payment): ?VendorSubscription
    {
        return DB::transaction(function () use ($payment): ?VendorSubscription {
            $subscription = VendorSubscription::query()
                ->with(['plan', 'vendor'])
                ->where('payment_id', $payment->id)
                ->lockForUpdate()
                ->first();

            if ($subscription === null) {
                return null;
            }

            if ($subscription->status === VendorSubscriptionStatus::Active) {
                return $subscription;
            }

            $startsAt = now();
            $endsAt = $subscription->plan !== null
                ? $this->resolveEndsAt($subscription->plan, $startsAt)
                : $subscription->ends_at;

            $this->supersedePreviousSubscriptions((int) $subscription->vendor_id, (int) $subscription->id);

            $subscription->forceFill([
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => VendorSubscriptionStatus::Active,
            ])->save();

            return $subscription->fresh(['plan', 'payment']);
        });
    }

    /**
     * Transition expired subscriptions into grace period or expired status.
     *
     * @return array{entered_grace: int, expired: int}
     */
    public function expireOverdue(?CarbonInterface $now = null): array
    {
        $now ??= now();
        $graceDays = $this->gracePeriodDays();
        $enteredGrace = 0;
        $expired = 0;

        DB::transaction(function () use ($now, $graceDays, &$enteredGrace, &$expired): void {
            $activeExpired = VendorSubscription::query()
                ->where('status', VendorSubscriptionStatus::Active->value)
                ->whereNotNull('ends_at')
                ->where('ends_at', '<=', $now)
                ->lockForUpdate()
                ->get();

            foreach ($activeExpired as $sub) {
                if ($graceDays > 0 && $sub->ends_at->copy()->addDays($graceDays)->greaterThan($now)) {
                    $sub->forceFill(['status' => VendorSubscriptionStatus::GracePeriod])->save();
                    $enteredGrace++;
                } else {
                    $sub->forceFill(['status' => VendorSubscriptionStatus::Expired])->save();
                    $expired++;
                }
            }

            $inGrace = VendorSubscription::query()
                ->where('status', VendorSubscriptionStatus::GracePeriod->value)
                ->whereNotNull('ends_at')
                ->lockForUpdate()
                ->get();

            foreach ($inGrace as $sub) {
                if (! $sub->isAccessible($graceDays, $now)) {
                    $sub->forceFill(['status' => VendorSubscriptionStatus::Expired])->save();
                    $expired++;
                }
            }
        });

        return [
            'entered_grace' => $enteredGrace,
            'expired' => $expired,
        ];
    }

    protected function createActivatedSubscription(Vendor $vendor, SubscriptionPlan $plan, ?int $paymentId = null): VendorSubscription
    {
        $startsAt = now();
        $endsAt = $this->resolveEndsAt($plan, $startsAt);

        $this->supersedePreviousSubscriptions((int) $vendor->id);

        return VendorSubscription::query()->create([
            'vendor_id' => $vendor->id,
            'plan_id' => $plan->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => VendorSubscriptionStatus::Active,
            'payment_id' => $paymentId,
        ]);
    }

    protected function supersedePreviousSubscriptions(int $vendorId, ?int $exceptId = null): void
    {
        VendorSubscription::query()
            ->where('vendor_id', $vendorId)
            ->when($exceptId !== null, fn ($q) => $q->where('id', '!=', $exceptId))
            ->whereIn('status', [
                VendorSubscriptionStatus::Active->value,
                VendorSubscriptionStatus::GracePeriod->value,
            ])
            ->update(['status' => VendorSubscriptionStatus::Expired->value]);
    }

    protected function resolveEndsAt(SubscriptionPlan $plan, CarbonInterface $startsAt): ?CarbonInterface
    {
        if ($plan->interval === SubscriptionInterval::Lifetime) {
            return null;
        }

        $days = (int) $plan->duration_days;
        if ($days <= 0) {
            $days = $plan->interval === SubscriptionInterval::Yearly ? 365 : 30;
        }

        return $startsAt->copy()->addDays($days);
    }
}
