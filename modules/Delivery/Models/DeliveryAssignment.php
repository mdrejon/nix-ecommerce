<?php

namespace Modules\Delivery\Models;

use App\Enums\DeliveryAssignmentStatus;
use App\Models\SubOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAssignment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'sub_order_id',
        'delivery_man_id',
        'status',
        'cod_amount',
        'collected_amount',
        'commission',
        'assigned_by',
        'assigned_at',
        'picked_up_at',
        'delivered_at',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeliveryAssignmentStatus::class,
            'cod_amount' => 'decimal:2',
            'collected_amount' => 'decimal:2',
            'commission' => 'decimal:2',
            'assigned_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(SubOrder::class);
    }

    public function deliveryMan(): BelongsTo
    {
        return $this->belongsTo(DeliveryMan::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
