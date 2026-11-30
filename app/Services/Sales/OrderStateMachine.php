<?php

namespace App\Services\Sales;

use App\Enums\OrderStatusType;
use App\Models\OrderStatus;
use Illuminate\Support\Collection;

class OrderStateMachine
{
    /**
     * Allowed transitions per system status type (§5.6).
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        'pending' => ['processing', 'on_hold', 'cancelled', 'failed'],
        'processing' => ['on_hold', 'shipped', 'delivered', 'completed', 'cancelled'],
        'on_hold' => ['processing', 'cancelled'],
        'shipped' => ['delivered', 'completed'],
        'delivered' => ['completed', 'refunded'],
        'completed' => ['refunded'],
        'cancelled' => [],
        'refunded' => [],
        'failed' => [],
    ];

    public function canTransition(OrderStatusType $from, OrderStatusType $to): bool
    {
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    /**
     * @return list<string>
     */
    public function allowedNextTypes(OrderStatusType $from): array
    {
        return self::TRANSITIONS[$from->value] ?? [];
    }

    /**
     * @return Collection<int, OrderStatus>
     */
    public function allowedStatusesFor(OrderStatus $current): Collection
    {
        $nextTypes = $this->allowedNextTypes($current->type);
        if ($nextTypes === []) {
            return collect();
        }

        return OrderStatus::query()
            ->whereIn('type', $nextTypes)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
