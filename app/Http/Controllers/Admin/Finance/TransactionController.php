<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\Direction;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\TransactionResource;
use App\Models\Transaction;
use App\Models\Vendor;
use App\Services\Finance\WalletService;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(protected WalletService $wallets) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('finance.view'), 403);

        $query = Transaction::query()->with(['vendor:id,name', 'user:id,name,email']);

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($vendorId = $request->query('vendor_id')) {
            $query->where('vendor_id', (int) $vendorId);
        }
        if ($dateFrom = $request->query('date_from')) {
            $query->whereDate('created_at', '>=', (string) $dateFrom);
        }
        if ($dateTo = $request->query('date_to')) {
            $query->whereDate('created_at', '<=', (string) $dateTo);
        }

        $transactions = TableQuery::for($query, $request)
            ->search(['number', 'description', 'vendor.name', 'user.name'])
            ->sortable(['id', 'number', 'amount', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Admin/Transactions/Index', [
            'transactions' => TransactionResource::collection($transactions),
            'filters' => $request->only(['search', 'type', 'status', 'vendor_id', 'date_from', 'date_to']),
            'options' => [
                'types' => TransactionType::options(),
                'statuses' => TransactionStatus::options(),
                'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('finance.edit'), 403);

        $validated = $request->validate([
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'direction' => ['required', Rule::enum(Direction::class)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $vendor = Vendor::query()->findOrFail((int) $validated['vendor_id']);
        $amount = (float) $validated['amount'];

        if ($validated['direction'] === Direction::Credit->value) {
            $this->wallets->credit(
                owner: $vendor,
                amount: $amount,
                type: TransactionType::Adjustment,
                description: $validated['description'],
                actor: $request->user(),
            );
        } else {
            $this->wallets->debit(
                owner: $vendor,
                amount: $amount,
                type: TransactionType::Adjustment,
                description: $validated['description'],
                actor: $request->user(),
            );
        }

        return back()->with('success', __('Manual wallet adjustment recorded.'));
    }

    public function edit(Request $request, Transaction $transaction): Response
    {
        abort_unless($request->user()?->can('finance.edit'), 403);

        $transaction->load(['vendor:id,name', 'user:id,name,email']);

        return Inertia::render('Admin/Transactions/Edit', [
            'transaction' => (new TransactionResource($transaction))->resolve($request),
            'statuses' => TransactionStatus::options(),
        ]);
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($request->user()?->can('finance.edit'), 403);

        abort_if(
            $transaction->type !== TransactionType::Adjustment,
            403,
            __('Only manual adjustment transactions can be edited.')
        );

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TransactionStatus::class)],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $transaction->update($validated);

        return redirect()->route('admin.transactions.index')->with('success', __('Transaction updated.'));
    }
}
