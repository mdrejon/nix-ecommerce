<?php

namespace App\Services\Finance;

use App\Enums\Direction;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Enums\WithdrawalStatus;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Models\WithdrawalMethod;
use App\Support\Settings\SettingsRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public function __construct(protected SettingsRepository $settings) {}

    public function walletFor(Vendor|User $owner): Wallet
    {
        return Wallet::query()->firstOrCreate(
            [
                'owner_type' => $owner->getMorphClass(),
                'owner_id' => $owner->getKey(),
            ],
            [
                'balance' => 0,
                'pending_balance' => 0,
                'currency' => (string) $this->settings->get('general.default_currency', 'BDT'),
            ]
        );
    }

    public function credit(
        Vendor|User $owner,
        float $amount,
        TransactionType $type,
        ?string $description = null,
        ?Model $reference = null,
        ?User $actor = null,
    ): Transaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => __('Amount must be greater than zero.')]);
        }

        return DB::transaction(function () use ($owner, $amount, $type, $description, $reference, $actor): Transaction {
            $wallet = $this->lockWallet($owner);
            $newBalance = round((float) $wallet->balance + $amount, 2);
            $wallet->forceFill(['balance' => $newBalance])->save();

            return Transaction::query()->create([
                'number' => $this->generateTransactionNumber(),
                'wallet_id' => $wallet->id,
                'user_id' => $owner instanceof User ? $owner->id : $actor?->id,
                'vendor_id' => $owner instanceof Vendor ? $owner->id : null,
                'type' => $type,
                'direction' => Direction::Credit,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'currency' => $wallet->currency,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'status' => TransactionStatus::Completed,
                'description' => $description,
                'created_by' => $actor?->id,
            ]);
        });
    }

    public function debit(
        Vendor|User $owner,
        float $amount,
        TransactionType $type,
        ?string $description = null,
        ?Model $reference = null,
        ?User $actor = null,
    ): Transaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => __('Amount must be greater than zero.')]);
        }

        return DB::transaction(function () use ($owner, $amount, $type, $description, $reference, $actor): Transaction {
            $wallet = $this->lockWallet($owner);

            if ((float) $wallet->balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => __('Insufficient wallet balance.'),
                ]);
            }

            $newBalance = round((float) $wallet->balance - $amount, 2);
            $wallet->forceFill(['balance' => $newBalance])->save();

            return Transaction::query()->create([
                'number' => $this->generateTransactionNumber(),
                'wallet_id' => $wallet->id,
                'user_id' => $owner instanceof User ? $owner->id : $actor?->id,
                'vendor_id' => $owner instanceof Vendor ? $owner->id : null,
                'type' => $type,
                'direction' => Direction::Debit,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'currency' => $wallet->currency,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'status' => TransactionStatus::Completed,
                'description' => $description,
                'created_by' => $actor?->id,
            ]);
        });
    }

    public function holdPending(
        Vendor|User $owner,
        float $amount,
        TransactionType $type = TransactionType::VendorEarning,
        ?string $description = null,
        ?Model $reference = null,
        ?User $actor = null,
    ): Transaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => __('Amount must be greater than zero.')]);
        }

        return DB::transaction(function () use ($owner, $amount, $type, $description, $reference, $actor): Transaction {
            $wallet = $this->lockWallet($owner);
            $wallet->forceFill([
                'pending_balance' => round((float) $wallet->pending_balance + $amount, 2),
            ])->save();

            return Transaction::query()->create([
                'number' => $this->generateTransactionNumber(),
                'wallet_id' => $wallet->id,
                'user_id' => $owner instanceof User ? $owner->id : $actor?->id,
                'vendor_id' => $owner instanceof Vendor ? $owner->id : null,
                'type' => $type,
                'direction' => Direction::Credit,
                'amount' => $amount,
                'balance_after' => (float) $wallet->balance,
                'currency' => $wallet->currency,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'status' => TransactionStatus::Pending,
                'description' => $description,
                'created_by' => $actor?->id,
            ]);
        });
    }

    public function releasePending(
        Vendor|User $owner,
        float $amount,
        ?string $description = null,
        ?Model $reference = null,
        ?User $actor = null,
    ): Transaction {
        $amount = round($amount, 2);

        return DB::transaction(function () use ($owner, $amount, $description, $reference, $actor): Transaction {
            $wallet = $this->lockWallet($owner);

            $deductPending = min((float) $wallet->pending_balance, $amount);
            $newPending = round((float) $wallet->pending_balance - $deductPending, 2);
            $newBalance = round((float) $wallet->balance + $amount, 2);

            $wallet->forceFill([
                'pending_balance' => $newPending,
                'balance' => $newBalance,
            ])->save();

            if ($reference !== null) {
                Transaction::query()
                    ->where('wallet_id', $wallet->id)
                    ->where('reference_type', $reference->getMorphClass())
                    ->where('reference_id', $reference->getKey())
                    ->where('status', TransactionStatus::Pending->value)
                    ->update(['status' => TransactionStatus::Completed->value]);
            }

            return Transaction::query()->create([
                'number' => $this->generateTransactionNumber(),
                'wallet_id' => $wallet->id,
                'user_id' => $owner instanceof User ? $owner->id : $actor?->id,
                'vendor_id' => $owner instanceof Vendor ? $owner->id : null,
                'type' => TransactionType::EarningRelease,
                'direction' => Direction::Credit,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'currency' => $wallet->currency,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'status' => TransactionStatus::Completed,
                'description' => $description ?? __('Released pending vendor earnings'),
                'created_by' => $actor?->id,
            ]);
        });
    }

    /**
     * @return array{fee: float, net_amount: float}
     */
    public function calculateWithdrawalFee(float $amount): array
    {
        $feeType = (string) $this->settings->get('withdrawal.fee_type', 'fixed');
        $feeValue = (float) $this->settings->get('withdrawal.fee', 0);

        $fee = $feeType === 'percent'
            ? round($amount * (max(0, $feeValue) / 100), 2)
            : round(max(0, $feeValue), 2);

        $fee = min($fee, $amount);

        return [
            'fee' => $fee,
            'net_amount' => round(max(0.0, $amount - $fee), 2),
        ];
    }

    public function requestWithdrawal(
        Vendor|User $owner,
        User $actor,
        float $amount,
        WithdrawalMethod $method,
    ): Withdrawal {
        $amount = round($amount, 2);
        $minAmount = (float) $this->settings->get('withdrawal.min_amount', 50);

        if ($amount < $minAmount) {
            throw ValidationException::withMessages([
                'amount' => __('Minimum withdrawal amount is :min.', ['min' => number_format($minAmount, 2)]),
            ]);
        }

        ['fee' => $fee, 'net_amount' => $netAmount] = $this->calculateWithdrawalFee($amount);

        return DB::transaction(function () use ($owner, $actor, $amount, $fee, $netAmount, $method): Withdrawal {
            $wallet = $this->lockWallet($owner);

            if ((float) $wallet->balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => __('Withdrawal amount exceeds available wallet balance.'),
                ]);
            }

            $newBalance = round((float) $wallet->balance - $amount, 2);
            $wallet->forceFill(['balance' => $newBalance])->save();

            $withdrawal = Withdrawal::query()->create([
                'number' => 'WDR-'.strtoupper(Str::random(10)),
                'owner_type' => $owner->getMorphClass(),
                'owner_id' => $owner->id,
                'user_id' => $actor->id,
                'wallet_id' => $wallet->id,
                'withdrawal_method_id' => $method->id,
                'amount' => $amount,
                'fee' => $fee,
                'net_amount' => $netAmount,
                'currency' => $wallet->currency,
                'method_type' => $method->type,
                'method_details' => $method->details ?? [],
                'status' => WithdrawalStatus::Pending,
            ]);

            Transaction::query()->create([
                'number' => $this->generateTransactionNumber(),
                'wallet_id' => $wallet->id,
                'user_id' => $actor->id,
                'vendor_id' => $owner instanceof Vendor ? $owner->id : null,
                'type' => TransactionType::Withdrawal,
                'direction' => Direction::Debit,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'currency' => $wallet->currency,
                'reference_type' => $withdrawal->getMorphClass(),
                'reference_id' => $withdrawal->id,
                'status' => TransactionStatus::Pending,
                'description' => __('Withdrawal request :num', ['num' => $withdrawal->number]),
                'created_by' => $actor->id,
            ]);

            return $withdrawal;
        });
    }

    public function approveWithdrawal(
        Withdrawal $withdrawal,
        User $admin,
        ?string $payoutReference = null,
        ?string $adminNote = null,
    ): Withdrawal {
        return DB::transaction(function () use ($withdrawal, $admin, $payoutReference, $adminNote): Withdrawal {
            $locked = Withdrawal::query()->where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [WithdrawalStatus::Pending, WithdrawalStatus::Approved], true)) {
                throw ValidationException::withMessages([
                    'status' => __('Withdrawal is already processed.'),
                ]);
            }

            $locked->forceFill([
                'status' => WithdrawalStatus::Paid,
                'payout_reference' => $payoutReference ?? $locked->payout_reference,
                'admin_note' => $adminNote ?? $locked->admin_note,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ])->save();

            Transaction::query()
                ->where('reference_type', $locked->getMorphClass())
                ->where('reference_id', $locked->id)
                ->where('type', TransactionType::Withdrawal->value)
                ->update(['status' => TransactionStatus::Completed->value]);

            return $locked->fresh(['wallet', 'owner', 'user']);
        });
    }

    public function rejectWithdrawal(Withdrawal $withdrawal, User $admin, string $adminNote): Withdrawal
    {
        return DB::transaction(function () use ($withdrawal, $admin, $adminNote): Withdrawal {
            $locked = Withdrawal::query()->where('id', $withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [WithdrawalStatus::Pending, WithdrawalStatus::Approved], true)) {
                throw ValidationException::withMessages([
                    'status' => __('Withdrawal cannot be rejected in its current state.'),
                ]);
            }

            $wallet = Wallet::query()->where('id', $locked->wallet_id)->lockForUpdate()->firstOrFail();
            $newBalance = round((float) $wallet->balance + (float) $locked->amount, 2);
            $wallet->forceFill(['balance' => $newBalance])->save();

            $locked->forceFill([
                'status' => WithdrawalStatus::Rejected,
                'admin_note' => $adminNote,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ])->save();

            Transaction::query()
                ->where('reference_type', $locked->getMorphClass())
                ->where('reference_id', $locked->id)
                ->where('type', TransactionType::Withdrawal->value)
                ->update(['status' => TransactionStatus::Cancelled->value]);

            Transaction::query()->create([
                'number' => $this->generateTransactionNumber(),
                'wallet_id' => $wallet->id,
                'user_id' => $locked->user_id,
                'vendor_id' => $locked->owner_type === 'vendor' ? $locked->owner_id : null,
                'type' => TransactionType::WithdrawalReversal,
                'direction' => Direction::Credit,
                'amount' => (float) $locked->amount,
                'balance_after' => $newBalance,
                'currency' => $wallet->currency,
                'reference_type' => $locked->getMorphClass(),
                'reference_id' => $locked->id,
                'status' => TransactionStatus::Completed,
                'description' => __('Withdrawal rejected: :reason', ['reason' => $adminNote]),
                'created_by' => $admin->id,
            ]);

            return $locked->fresh(['wallet', 'owner', 'user']);
        });
    }

    protected function lockWallet(Vendor|User $owner): Wallet
    {
        $wallet = Wallet::query()
            ->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', $owner->getKey())
            ->lockForUpdate()
            ->first();

        if ($wallet !== null) {
            return $wallet;
        }

        $created = $this->walletFor($owner);

        return Wallet::query()->where('id', $created->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Debit vendor earnings (consuming pending balance first, then available balance, never negative).
     */
    public function debitVendorForRefund(
        Vendor $vendor,
        float $amount,
        ?string $description = null,
        ?Model $reference = null,
        ?User $actor = null,
    ): ?Transaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($vendor, $amount, $description, $reference, $actor): ?Transaction {
            $wallet = $this->lockWallet($vendor);
            $pending = (float) $wallet->pending_balance;
            $available = (float) $wallet->balance;

            $fromPending = min($pending, $amount);
            $remaining = round($amount - $fromPending, 2);
            $fromAvailable = min($available, $remaining);
            $debitedTotal = round($fromPending + $fromAvailable, 2);

            if ($debitedTotal <= 0) {
                return null;
            }

            $newPending = round(max(0.0, $pending - $fromPending), 2);
            $newBalance = round(max(0.0, $available - $fromAvailable), 2);

            $wallet->forceFill([
                'pending_balance' => $newPending,
                'balance' => $newBalance,
            ])->save();

            return Transaction::query()->create([
                'number' => $this->generateTransactionNumber(),
                'wallet_id' => $wallet->id,
                'user_id' => $actor?->id,
                'vendor_id' => $vendor->id,
                'type' => TransactionType::RefundDebit,
                'direction' => Direction::Debit,
                'amount' => $debitedTotal,
                'balance_after' => $newBalance,
                'currency' => $wallet->currency,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'status' => TransactionStatus::Completed,
                'description' => $description,
                'created_by' => $actor?->id,
            ]);
        });
    }

    protected function generateTransactionNumber(): string
    {
        return 'TXN-'.strtoupper(Str::random(10));
    }
}
