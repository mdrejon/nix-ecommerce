<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Finance\WithdrawalResource;
use App\Models\Withdrawal;
use App\Services\Finance\WalletService;
use App\Support\Tables\TableQuery;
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
        abort_unless($request->user()?->can('finance.view'), 403);

        $query = Withdrawal::query()->with(['owner', 'user:id,name,email']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $withdrawals = TableQuery::for($query, $request)
            ->search(['number', 'payout_reference', 'user.name', 'user.email'])
            ->sortable(['id', 'number', 'amount', 'status', 'created_at'], 'id', 'desc')
            ->paginate();

        $counts = Withdrawal::query()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        return Inertia::render('Admin/Withdrawals/Index', [
            'withdrawals' => WithdrawalResource::collection($withdrawals),
            'status_counts' => collect(WithdrawalStatus::cases())->map(fn (WithdrawalStatus $st): array => [
                'value' => $st->value,
                'label' => $st->label(),
                'count' => (int) ($counts[$st->value] ?? 0),
            ])->values()->all(),
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function edit(Request $request, Withdrawal $withdrawal): Response
    {
        abort_unless($request->user()?->can('finance.edit'), 403);

        $withdrawal->load(['owner', 'user:id,name,email']);

        return Inertia::render('Admin/Withdrawals/Edit', [
            'withdrawal' => (new WithdrawalResource($withdrawal))->resolve($request),
            'statuses' => WithdrawalStatus::options(),
        ]);
    }

    public function update(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        abort_unless($request->user()?->can('finance.edit'), 403);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'paid', 'reject'])],
            'payout_reference' => ['nullable', 'string', 'max:191'],
            'admin_note' => ['nullable', 'required_if:action,reject', 'string', 'max:1000'],
        ]);

        if ($validated['action'] === 'reject') {
            $this->wallets->rejectWithdrawal($withdrawal, $request->user(), (string) $validated['admin_note']);

            return redirect()->route('admin.withdrawals.index')->with('success', __('Withdrawal rejected and balance refunded.'));
        }

        $this->wallets->approveWithdrawal(
            $withdrawal,
            $request->user(),
            $validated['payout_reference'] ?? null,
            $validated['admin_note'] ?? null,
        );

        return redirect()->route('admin.withdrawals.index')->with('success', __('Withdrawal marked as paid.'));
    }
}
