<?php

namespace Modules\Delivery\Http\Controllers\Delivery;

use App\Enums\WithdrawalMethodType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\TransactionResource;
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

class WithdrawalController extends Controller
{
    public function __construct(protected WalletService $wallets) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $wallet = $this->wallets->walletFor($user);

        $withdrawals = Withdrawal::query()
            ->with('withdrawalMethod')
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->id)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $methods = WithdrawalMethod::query()
            ->where('owner_type', $user->getMorphClass())
            ->where('owner_id', $user->id)
            ->get();

        $transactions = $wallet->transactions()->latest('id')->limit(20)->get();

        return Inertia::render('Delivery::Delivery/Withdrawals', [
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'pending_balance' => (float) $wallet->pending_balance,
                'currency' => $wallet->currency,
            ],
            'withdrawals' => WithdrawalResource::collection($withdrawals),
            'methods' => WithdrawalMethodResource::collection($methods)->resolve($request),
            'transactions' => TransactionResource::collection($transactions)->resolve($request),
            'options' => [
                'method_types' => WithdrawalMethodType::options(),
            ],
        ]);
    }

    public function storeMethod(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(WithdrawalMethodType::class)],
            'details' => ['required', 'array', 'min:1'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        WithdrawalMethod::query()->create([
            'owner_type' => $user->getMorphClass(),
            'owner_id' => $user->id,
            'type' => WithdrawalMethodType::from((string) $validated['type']),
            'details' => $validated['details'],
            'is_default' => (bool) ($validated['is_default'] ?? true),
        ]);

        return back()->with('success', __('Withdrawal method saved.'));
    }

    public function store(Request $request): RedirectResponse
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
