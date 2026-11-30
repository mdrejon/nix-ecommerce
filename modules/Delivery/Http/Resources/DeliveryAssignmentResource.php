<?php

namespace Modules\Delivery\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Delivery\Models\DeliveryAssignment;

/** @mixin DeliveryAssignment */
class DeliveryAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sub_order_id' => $this->sub_order_id,
            'delivery_man_id' => $this->delivery_man_id,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'cod_amount' => (float) $this->cod_amount,
            'collected_amount' => (float) $this->collected_amount,
            'commission' => (float) $this->commission,
            'assigned_at' => $this->assigned_at?->toIso8601String(),
            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'note' => $this->note,
            'sub_order' => $this->whenLoaded('subOrder', fn (): ?array => $this->subOrder ? [
                'id' => $this->subOrder->id,
                'number' => $this->subOrder->number,
                'grand_total' => (float) $this->subOrder->grand_total,
                'order_number' => $this->subOrder->order?->number,
                'customer_name' => $this->subOrder->order?->customer_name,
                'customer_phone' => $this->subOrder->order?->customer_phone,
                'payment_method' => $this->subOrder->order?->payment_method,
            ] : null),
            'delivery_man' => $this->whenLoaded('deliveryMan', fn (): ?array => $this->deliveryMan ? [
                'id' => $this->deliveryMan->id,
                'name' => $this->deliveryMan->user?->name,
                'phone' => $this->deliveryMan->user?->phone,
            ] : null),
        ];
    }
}
