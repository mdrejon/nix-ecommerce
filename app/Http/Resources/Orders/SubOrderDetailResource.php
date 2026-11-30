<?php

namespace App\Http\Resources\Orders;

use App\Services\Sales\OrderStateMachine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubOrderDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stateMachine = app(OrderStateMachine::class);
        $order = $this->order;

        return [
            'id' => $this->id,
            'number' => $this->number,
            'order_number' => $order?->number,
            'placed_at' => $order?->placed_at?->toIso8601String(),
            'customer' => $order ? [
                'name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
            ] : null,
            'payment' => $order ? [
                'status' => $order->payment_status?->value,
                'method' => $order->payment_method,
                'currency' => $order->currency,
            ] : null,
            'status' => $this->status ? [
                'id' => $this->status->id,
                'name' => $this->status->name,
                'type' => $this->status->type?->value,
                'color' => $this->status->color,
            ] : null,
            'allowed_statuses' => $this->status
                ? $stateMachine->allowedStatusesFor($this->status)->map(fn ($st): array => [
                    'id' => $st->id,
                    'name' => $st->name,
                    'type' => $st->type?->value,
                    'color' => $st->color,
                ])->values()->all()
                : [],
            'items' => $this->items->map(fn ($item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'sku' => $item->sku,
                'variation_label' => $item->variation_label,
                'qty' => (int) $item->qty,
                'shipped_qty' => (int) $item->shipped_qty,
                'unit_price' => (float) $item->unit_price,
                'discount' => (float) $item->discount,
                'tax' => (float) $item->tax,
                'total' => (float) $item->total,
                'commission_amount' => (float) $item->commission_amount,
            ])->values()->all(),
            'totals' => [
                'subtotal' => (float) $this->subtotal,
                'discount_total' => (float) $this->discount_total,
                'shipping_total' => (float) $this->shipping_total,
                'tax_total' => (float) $this->tax_total,
                'grand_total' => (float) $this->grand_total,
                'commission_total' => (float) $this->commission_total,
                'vendor_earning' => (float) $this->vendor_earning,
            ],
            'shipments' => $this->shipments->map(fn ($sh): array => [
                'id' => $sh->id,
                'provider_name' => $sh->provider_name,
                'tracking_number' => $sh->tracking_number,
                'tracking_url' => $sh->tracking_url,
                'status' => $sh->status,
                'shipped_at' => $sh->shipped_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }
}
