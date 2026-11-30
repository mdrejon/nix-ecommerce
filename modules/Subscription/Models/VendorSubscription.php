<?php

namespace Modules\Subscription\Models;

use App\Enums\VendorSubscriptionStatus;
use App\Models\Payment;
use App\Models\Vendor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorSubscription extends Model
{
    protected $table = 'vendor_subscriptions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'plan_id',
        'starts_at',
        'ends_at',
        'status',
        'payment_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => VendorSubscriptionStatus::class,
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isAccessible(int $graceDays = 0, ?CarbonInterface $now = null): bool
    {
        $now ??= now();

        if (! in_array($this->status, [VendorSubscriptionStatus::Active, VendorSubscriptionStatus::GracePeriod], true)) {
            return false;
        }

        if ($this->ends_at === null) {
            return true;
        }

        if ($this->ends_at->greaterThan($now)) {
            return true;
        }

        if ($graceDays > 0) {
            return $this->ends_at->copy()->addDays($graceDays)->greaterThan($now);
        }

        return false;
    }
}
