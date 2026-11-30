<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\TransactionResource;
use App\Models\Transaction;
use App\Services\Finance\WalletService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function __construct(protected WalletService $wallets) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $wallet = $this->wallets->walletFor($user);
        $transactions = Transaction::query()
            ->where('wallet_id', $wallet->id)
            ->latest('id')
            ->paginate(20);

        return Inertia::render('Storefront/Account/Wallet/Index', [
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'pending_balance' => (float) $wallet->pending_balance,
                'currency' => $wallet->currency,
            ],
            'transactions' => TransactionResource::collection($transactions),
        ]);
    }
}
