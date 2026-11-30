<?php

namespace App\Models;

use App\Enums\WithdrawalMethodType;
use App\Enums\WithdrawalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Withdrawal extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'owner_type',
        'owner_id',
        'user_id',
        'wallet_id',
        'withdrawal_method_id',
        'amount',
        'fee',
        'net_amount',
        'currency',
        'method_type',
        'method_details',
        'status',
        'admin_note',
        'processed_by',
        'processed_at',
        'payout_reference',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method_type' => WithdrawalMethodType::class,
            'method_details' => 'encrypted:array',
            'status' => WithdrawalStatus::class,
            'amount' => 'decimal:2',
            'fee' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function withdrawalMethod(): BelongsTo
    {
        return $this->belongsTo(WithdrawalMethod::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
