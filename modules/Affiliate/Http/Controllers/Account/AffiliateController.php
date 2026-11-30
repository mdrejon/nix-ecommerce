<?php

namespace Modules\Affiliate\Http\Controllers\Account;

use App\Enums\AffiliateReferralStatus;
use App\Enums\WithdrawalMethodType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\WithdrawalMethodResource;
use App\Http\Resources\Finance\WithdrawalResource;
use App\Models\Withdrawal;
use App\Models\WithdrawalMethod;
use App\Services\Finance\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Affiliate\Http\Resources\AffiliateReferralResource;
use Modules\Affiliate\Http\Resources\AffiliateResource;
use Modules\Affiliate\Models\Affiliate;
use Modules\Affiliate\Models\AffiliateReferral;
use Modules\Affiliate\Services\AffiliateService;

class AffiliateController extends Controller
{
    public function __construct(
        protected AffiliateService $affiliates,
        protected WalletService $wallets,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $affiliate = Affiliate::query()
            ->withCount(['clicks', 'referrals'])
            ->where('user_id', $user->id)
            ->first();

        $wallet = $this->wallets->walletFor($user);

        $referrals = $affiliate !== null
            ? AffiliateReferral::query()
                ->with('order')
                ->where('affiliate_id', $affiliate->id)
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
            : null;

        $methods = WithdrawalMethod::query()
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->id)
            ->get();

        $withdrawals = Withdrawal::query()
            ->with('withdrawalMethod')
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->id)
            ->latest('id')
            ->limit(20)
            ->get();

        return Inertia::render('Affiliate::Account/Index', [
            'affiliate' => $affiliate ? AffiliateResource::make($affiliate)->resolve($request) : null,
            'stats' => [
                'clicks' => (int) ($affiliate?->clicks_count ?? 0),
                'referrals' => (int) ($affiliate?->referrals_count ?? 0),
                'pending_commission' => $affiliate !== null
                    ? round((float) $affiliate->referrals()->where('status', AffiliateReferralStatus::Pending->value)->sum('commission'), 2)
                    : 0.0,
                'paid_commission' => $affiliate !== null
                    ? round((float) $affiliate->referrals()->where('status', AffiliateReferralStatus::Paid->value)->sum('commission'), 2)
                    : 0.0,
            ],
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'currency' => $wallet->currency,
            ],
            'referrals' => $referrals ? AffiliateReferralResource::collection($referrals) : [],
            'methods' => WithdrawalMethodResource::collection($methods)->resolve($request),
            'withdrawals' => WithdrawalResource::collection($withdrawals)->resolve($request),
            'options' => [
                'method_types' => WithdrawalMethodType::options(),
            ],
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'alpha_dash', 'min:3', 'max:30'],
        ]);

        $this->affiliates->apply($user, $validated['code'] ?? null);

        return back()->with('success', __('Affiliate application submitted.'));
    }

    public function storeMethod(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(WithdrawalMethodType::class)],
            'details' => ['required', 'array', 'min:1'],
        ]);

        WithdrawalMethod::query()->create([
            'owner_type' => $user->getMorphClass(),
            'owner_id' => $user->id,
            'type' => WithdrawalMethodType::from((string) $validated['type']),
            'details' => $validated['details'],
            'is_default' => true,
        ]);

        return back()->with('success', __('Withdrawal method saved.'));
    }

    public function requestWithdrawal(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'withdrawal_method_id' => ['required', 'integer', 'exists:withdrawal_methods,id'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $method = WithdrawalMethod::query()
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->id)
            ->findOrFail((int) $validated['withdrawal_method_id']);

        $this->wallets->requestWithdrawal($user, $user, (float) $validated['amount'], $method);

        return back()->with('success', __('Withdrawal request submitted.'));
    }
}
