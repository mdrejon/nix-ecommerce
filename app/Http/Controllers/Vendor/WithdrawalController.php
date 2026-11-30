<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\WithdrawalMethodType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\WithdrawalMethodResource;
use App\Http\Resources\Finance\WithdrawalResource;
use App\Models\Vendor;
use App\Models\Withdrawal;
use App\Models\WithdrawalMethod;
use App\Services\Finance\WalletService;
use App\Support\Settings\SettingsRepository;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class WithdrawalController extends Controller
{
    public function __construct(
        protected WalletService $wallets,
        protected SettingsRepository $settings,
    ) {}

    public function index(Request $request): Response
    {
        $vendor = $this->authorizedVendor($request, 'vendor.withdrawals.view');
        $wallet = $this->wallets->walletFor($vendor);

        $withdrawals = TableQuery::for(
            Withdrawal::query()->where('owner_type', $vendor->getMorphClass())->where('owner_id', $vendor->id),
            $request
        )
            ->search(['number', 'payout_reference'])
            ->sortable(['id', 'amount', 'status', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Withdrawals/Index', [
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'pending_balance' => (float) $wallet->pending_balance,
                'currency' => $wallet->currency,
            ],
            'withdrawals' => WithdrawalResource::collection($withdrawals),
        ]);
    }

    public function create(Request $request): Response
    {
        $vendor = $this->authorizedVendor($request, 'vendor.withdrawals.request');
        $wallet = $this->wallets->walletFor($vendor);
        $methods = WithdrawalMethod::query()->where('vendor_id', $vendor->id)->orderByDesc('is_default')->get();

        return Inertia::render('Vendor/Withdrawals/Request', [
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'pending_balance' => (float) $wallet->pending_balance,
                'currency' => $wallet->currency,
            ],
            'methods' => WithdrawalMethodResource::collection($methods),
            'settings' => [
                'min_amount' => (float) $this->settings->get('withdrawal.min_amount', 50),
                'fee_type' => (string) $this->settings->get('withdrawal.fee_type', 'fixed'),
                'fee' => (float) $this->settings->get('withdrawal.fee', 0),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.withdrawals.request');

        if (module_enabled('FormBuilder')
            && (bool) setting('vendor.kyc_required', false)
            && ! $vendor->is_verified) {
            throw ValidationException::withMessages([
                'amount' => __('KYC verification is required before requesting withdrawals.'),
            ]);
        }

        $validated = $request->validate([
            'withdrawal_method_id' => ['required', 'integer', Rule::exists('withdrawal_methods', 'id')->where('vendor_id', $vendor->id)],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $method = WithdrawalMethod::query()
            ->where('vendor_id', $vendor->id)
            ->findOrFail((int) $validated['withdrawal_method_id']);

        $this->wallets->requestWithdrawal(
            $vendor,
            $request->user(),
            (float) $validated['amount'],
            $method,
        );

        return redirect()->route('vendor.withdrawals.index')->with('success', __('Withdrawal request submitted.'));
    }

    public function settings(Request $request): Response
    {
        $vendor = $this->authorizedVendor($request, 'vendor.withdrawals.view');
        $methods = WithdrawalMethod::query()->where('vendor_id', $vendor->id)->orderByDesc('is_default')->get();

        return Inertia::render('Vendor/Withdrawals/Settings', [
            'methods' => WithdrawalMethodResource::collection($methods),
            'types' => WithdrawalMethodType::options(),
        ]);
    }

    public function storeMethod(Request $request): RedirectResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.withdrawals.request');

        $validated = $request->validate([
            'type' => ['required', Rule::enum(WithdrawalMethodType::class)],
            'details' => ['required', 'array'],
            'is_default' => ['boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            WithdrawalMethod::query()->where('vendor_id', $vendor->id)->update(['is_default' => false]);
        }

        WithdrawalMethod::query()->create([
            'vendor_id' => $vendor->id,
            'owner_type' => $vendor->getMorphClass(),
            'owner_id' => $vendor->id,
            'type' => $validated['type'],
            'details' => $validated['details'],
            'is_default' => (bool) ($validated['is_default'] ?? false),
        ]);

        return back()->with('success', __('Withdrawal method saved.'));
    }

    public function destroyMethod(Request $request, WithdrawalMethod $method): RedirectResponse
    {
        $vendor = $this->authorizedVendor($request, 'vendor.withdrawals.request');
        abort_unless((int) $method->vendor_id === (int) $vendor->id, 403);

        $method->delete();

        return back()->with('success', __('Withdrawal method deleted.'));
    }

    protected function authorizedVendor(Request $request, string $permission): Vendor
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->can($permission) || $user->hasRole('vendor')), 403);

        $vendorRecord = $user->currentVendor();
        abort_unless($vendorRecord !== null, 403);

        return Vendor::query()->findOrFail($vendorRecord->id);
    }
}
