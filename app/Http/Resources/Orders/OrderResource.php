<?php

namespace App\Http\Resources\Orders;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'channel' => $this->channel?->value ?? (string) $this->channel,
            'status' => $this->status ? [
                'id' => $this->status->id,
                'name' => $this->status->name,
                'slug' => $this->status->slug,
                'type' => $this->status->type?->value,
                'color' => $this->status->color,
            ] : null,
            'payment_status' => $this->payment_status?->value ?? (string) $this->payment_status,
            'payment_status_label' => $this->payment_status?->label(),
            'payment_method' => $this->payment_method,
            'currency' => $this->currency,
            'exchange_rate' => (float) $this->exchange_rate,
            'subtotal' => (float) $this->subtotal,
            'discount_total' => (float) $this->discount_total,
            'shipping_total' => (float) $this->shipping_total,
            'tax_total' => (float) $this->tax_total,
            'grand_total' => (float) $this->grand_total,
            'paid_total' => (float) $this->paid_total,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'note' => $this->note,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->map(fn ($addr): array => [
                'type' => $addr->type?->value ?? (string) $addr->type,
                'first_name' => $addr->first_name,
                'last_name' => $addr->last_name,
                'company_name' => $addr->company_name,
                'email' => $addr->email,
                'phone' => $addr->phone,
                'address_1' => $addr->address_1,
                'address_2' => $addr->address_2,
                'country_name' => $addr->country_name,
                'state_name' => $addr->state_name,
                'city_name' => $addr->city_name,
                'zip' => $addr->zip,
            ])->values()->all()),
            'sub_orders' => $this->whenLoaded('subOrders', fn () => $this->subOrders->map(fn ($sub): array => [
                'id' => $sub->id,
                'number' => $sub->number,
                'vendor_id' => $sub->vendor_id,
                'vendor_name' => $sub->vendor?->name,
                'subtotal' => (float) $sub->subtotal,
                'discount_total' => (float) $sub->discount_total,
                'shipping_total' => (float) $sub->shipping_total,
                'tax_total' => (float) $sub->tax_total,
                'grand_total' => (float) $sub->grand_total,
                'commission_total' => (float) $sub->commission_total,
                'vendor_earning' => (float) $sub->vendor_earning,
                'shipping_method_code' => $sub->shipping_method_code,
                'shipping_method_name' => $sub->shipping_method_name,
                'items' => $sub->relationLoaded('items') ? $sub->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'variation_id' => $item->variation_id,
                    'product_name' => $item->product_name,
                    'sku' => $item->sku,
                    'variation_label' => $item->variation_label,
                    'image_url' => $item->image_url,
                    'qty' => (int) $item->qty,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => (float) $item->subtotal,
                    'discount' => (float) $item->discount,
                    'tax' => (float) $item->tax,
                    'total' => (float) $item->total,
                ])->values()->all() : [],
            ])->values()->all()),
        ];
    }
}
