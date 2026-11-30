<?php

namespace Modules\Refund\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'qty' => $this->qty,
            'amount' => (float) $this->amount,
            'details' => $this->details,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'refund_method' => $this->refund_method?->value,
            'restock' => (bool) $this->restock,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'order' => $this->whenLoaded('order', fn () => [
                'id' => $this->order->id,
                'number' => $this->order->number,
                'currency' => $this->order->currency,
            ]),
            'order_item' => $this->whenLoaded('orderItem', fn () => [
                'id' => $this->orderItem->id,
                'product_name' => $this->orderItem->product_name,
                'sku' => $this->orderItem->sku,
                'qty' => $this->orderItem->qty,
                'unit_price' => (float) $this->orderItem->unit_price,
            ]),
            'reason' => $this->whenLoaded('reason', fn () => $this->reason ? [
                'id' => $this->reason->id,
                'name' => $this->reason->name,
            ] : null),
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'vendor' => $this->whenLoaded('vendor', fn () => $this->vendor ? [
                'id' => $this->vendor->id,
                'name' => $this->vendor->name,
            ] : null),
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn ($msg) => [
                'id' => $msg->id,
                'message' => $msg->message,
                'user_id' => $msg->user_id,
                'sender_name' => $msg->relationLoaded('user') ? $msg->user?->name : null,
                'created_at' => $msg->created_at?->toIso8601String(),
            ])),
        ];
    }
}
