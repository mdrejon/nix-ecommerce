<?php

namespace Modules\Refund\Models;

use App\Enums\RefundMethod;
use App\Enums\RefundStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Traits\HasActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Refund extends Model
{
    use HasActivityLog;

    protected $fillable = [
        'number',
        'order_id',
        'sub_order_id',
        'order_item_id',
        'user_id',
        'vendor_id',
        'refund_reason_id',
        'qty',
        'amount',
        'details',
        'status',
        'refund_method',
        'restock',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'amount' => 'decimal:2',
            'status' => RefundStatus::class,
            'refund_method' => RefundMethod::class,
            'restock' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(RefundReason::class, 'refund_reason_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(RefundMessage::class)->orderBy('id');
    }
}
