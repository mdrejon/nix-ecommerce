<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\TransactionResource;
use App\Models\Transaction;
use App\Models\Vendor;
use App\Services\Finance\WalletService;
use App\Support\Tables\TableQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(protected WalletService $wallets) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->can('vendor.transactions.view') || $user->hasRole('vendor')), 403);

        $vendorRecord = $user->currentVendor();
        abort_unless($vendorRecord !== null, 403);

        $vendor = Vendor::query()->findOrFail($vendorRecord->id);
        $wallet = $this->wallets->walletFor($vendor);

        $query = Transaction::query()->where('vendor_id', $vendor->id);

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        $transactions = TableQuery::for($query, $request)
            ->search(['number', 'description'])
            ->sortable(['id', 'number', 'amount', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Vendor/Transactions/Index', [
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'pending_balance' => (float) $wallet->pending_balance,
                'currency' => $wallet->currency,
            ],
            'transactions' => TransactionResource::collection($transactions),
            'filters' => $request->only(['search', 'type']),
        ]);
    }
}
