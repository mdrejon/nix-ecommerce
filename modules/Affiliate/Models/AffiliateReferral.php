<?php

namespace Modules\Affiliate\Models;

use App\Enums\AffiliateReferralStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateReferral extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'affiliate_id',
        'order_id',
        'order_amount',
        'commission',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_amount' => 'decimal:2',
            'commission' => 'decimal:2',
            'status' => AffiliateReferralStatus::class,
        ];
    }

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
