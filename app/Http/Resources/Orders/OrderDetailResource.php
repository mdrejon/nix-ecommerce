<?php

namespace App\Http\Resources\Orders;

use App\Services\Sales\OrderStateMachine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stateMachine = app(OrderStateMachine::class);

        $billing = $this->addresses->firstWhere('type.value', 'billing')
            ?? $this->addresses->firstWhere('type', 'billing');
        $shipping = $this->addresses->firstWhere('type.value', 'shipping')
            ?? $this->addresses->firstWhere('type', 'shipping');

        return [
            'id' => $this->id,
            'number' => $this->number,
            'channel' => $this->channel?->value ?? (string) $this->channel,
            'dates' => [
                'placed_at' => $this->placed_at?->toIso8601String(),
                'paid_at' => $this->paid_at?->toIso8601String(),
                'completed_at' => $this->completed_at?->toIso8601String(),
                'cancelled_at' => $this->cancelled_at?->toIso8601String(),
                'created_at' => $this->created_at?->toIso8601String(),
            ],
            'customer' => [
                'id' => $this->user_id,
                'name' => $this->customer_name,
                'email' => $this->customer_email,
                'phone' => $this->customer_phone,
            ],
            'addresses' => [
                'billing' => $billing ? $this->formatAddress($billing) : null,
                'shipping' => $shipping ? $this->formatAddress($shipping) : null,
            ],
            'payment' => [
                'status' => $this->payment_status?->value ?? (string) $this->payment_status,
                'status_label' => $this->payment_status?->label(),
                'status_color' => $this->payment_status?->color(),
                'method' => $this->payment_method,
                'paid_total' => (float) $this->paid_total,
                'refunded_total' => (float) $this->refunded_total,
                'paid_at' => $this->paid_at?->toIso8601String(),
            ],
            'status' => $this->status ? [
                'id' => $this->status->id,
                'name' => $this->status->name,
                'slug' => $this->status->slug,
                'type' => $this->status->type?->value,
                'color' => $this->status->color,
                'customer_can_cancel' => (bool) $this->status->customer_can_cancel,
            ] : null,
            'allowed_statuses' => $this->status
                ? $stateMachine->allowedStatusesFor($this->status)->map(fn ($st): array => [
                    'id' => $st->id,
                    'name' => $st->name,
                    'type' => $st->type?->value,
                    'color' => $st->color,
                ])->values()->all()
                : [],
            'totals' => [
                'currency' => $this->currency,
                'exchange_rate' => (float) $this->exchange_rate,
                'subtotal' => (float) $this->subtotal,
                'discount_total' => (float) $this->discount_total,
                'shipping_total' => (float) $this->shipping_total,
                'tax_total' => (float) $this->tax_total,
                'grand_total' => (float) $this->grand_total,
            ],
            'note' => $this->note,
            'sub_orders' => $this->subOrders->map(function ($sub) use ($stateMachine): array {
                $latestShipment = $sub->shipments->first();

                return [
                    'id' => $sub->id,
                    'number' => $sub->number,
                    'vendor' => $sub->vendor ? [
                        'id' => $sub->vendor->id,
                        'name' => $sub->vendor->name,
                        'slug' => $sub->vendor->slug,
                    ] : ['id' => null, 'name' => __('In-House'), 'slug' => null],
                    'status' => $sub->status ? [
                        'id' => $sub->status->id,
                        'name' => $sub->status->name,
                        'type' => $sub->status->type?->value,
                        'color' => $sub->status->color,
                        'customer_can_cancel' => (bool) $sub->status->customer_can_cancel,
                    ] : null,
                    'allowed_statuses' => $sub->status
                        ? $stateMachine->allowedStatusesFor($sub->status)->map(fn ($st): array => [
                            'id' => $st->id,
                            'name' => $st->name,
                            'type' => $st->type?->value,
                            'color' => $st->color,
                        ])->values()->all()
                        : [],
                    'items' => $sub->items->map(fn ($item): array => [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'variation_id' => $item->variation_id,
                        'product_name' => $item->product_name,
                        'sku' => $item->sku,
                        'variation_label' => $item->variation_label,
                        'image_url' => $item->image_url,
                        'qty' => (int) $item->qty,
                        'shipped_qty' => (int) $item->shipped_qty,
                        'refunded_qty' => (int) $item->refunded_qty,
                        'unit_price' => (float) $item->unit_price,
                        'subtotal' => (float) $item->subtotal,
                        'discount' => (float) $item->discount,
                        'tax' => (float) $item->tax,
                        'total' => (float) $item->total,
                        'commission_amount' => (float) $item->commission_amount,
                    ])->values()->all(),
                    'totals' => [
                        'subtotal' => (float) $sub->subtotal,
                        'discount_total' => (float) $sub->discount_total,
                        'shipping_total' => (float) $sub->shipping_total,
                        'tax_total' => (float) $sub->tax_total,
                        'grand_total' => (float) $sub->grand_total,
                        'commission_total' => (float) $sub->commission_total,
                        'vendor_earning' => (float) $sub->vendor_earning,
                    ],
                    'shipping' => [
                        'method_code' => $sub->shipping_method_code,
                        'method_name' => $sub->shipping_method_name,
                        'shipped_at' => $sub->shipped_at?->toIso8601String(),
                        'delivered_at' => $sub->delivered_at?->toIso8601String(),
                    ],
                    'tracking' => $latestShipment ? [
                        'provider_name' => $latestShipment->provider_name,
                        'tracking_number' => $latestShipment->tracking_number,
                        'tracking_url' => $latestShipment->tracking_url,
                    ] : null,
                    'shipments' => $sub->shipments->map(fn ($sh): array => [
                        'id' => $sh->id,
                        'provider_name' => $sh->provider_name,
                        'tracking_number' => $sh->tracking_number,
                        'tracking_url' => $sh->tracking_url,
                        'status' => $sh->status,
                        'shipped_at' => $sh->shipped_at?->toIso8601String(),
                        'items' => $sh->items->map(fn ($si): array => [
                            'order_item_id' => $si->order_item_id,
                            'qty' => (int) $si->qty,
                        ])->values()->all(),
                    ])->values()->all(),
                ];
            })->values()->all(),
            'histories' => $this->statusHistories->map(fn ($h): array => [
                'id' => $h->id,
                'sub_order_id' => $h->sub_order_id,
                'from_status' => $h->fromStatus?->name,
                'to_status' => $h->toStatus?->name,
                'user_name' => $h->user?->name,
                'note' => $h->note,
                'created_at' => $h->created_at?->toIso8601String(),
            ])->values()->all(),
            'notes' => $this->notes->map(fn ($n): array => [
                'id' => $n->id,
                'note' => $n->note,
                'user_name' => $n->user?->name,
                'is_customer_visible' => (bool) $n->is_customer_visible,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values()->all(),
            'payments' => $this->payments->map(fn ($p): array => [
                'id' => $p->id,
                'gateway' => $p->gateway,
                'gateway_reference' => $p->gateway_reference,
                'amount' => (float) $p->amount,
                'status' => $p->status?->value ?? (string) $p->status,
                'paid_at' => $p->paid_at?->toIso8601String(),
                'payload' => $p->payload ?? [],
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatAddress(object $address): array
    {
        return [
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'company_name' => $address->company_name,
            'email' => $address->email,
            'phone' => $address->phone,
            'address_1' => $address->address_1,
            'address_2' => $address->address_2,
            'country_name' => $address->country_name,
            'state_name' => $address->state_name,
            'city_name' => $address->city_name,
            'zip' => $address->zip,
        ];
    }
}
