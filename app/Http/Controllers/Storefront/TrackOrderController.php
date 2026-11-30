<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrackOrderController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $number = trim((string) $request->query('number', ''));
        $contact = trim((string) $request->query('contact', $request->query('email', $request->query('phone', ''))));

        $order = null;
        $notFound = false;

        if ($number !== '' && $contact !== '') {
            $candidate = Order::query()
                ->where('number', $number)
                ->where(function ($q) use ($contact): void {
                    $q->where('customer_email', $contact)
                        ->orWhere('customer_phone', $contact);
                })
                ->with([
                    'status',
                    'subOrders.vendor:id,name',
                    'subOrders.status',
                    'subOrders.shipments',
                    'statusHistories.fromStatus',
                    'statusHistories.toStatus',
                ])
                ->first();

            if ($candidate !== null) {
                $order = [
                    'number' => $candidate->number,
                    'placed_at' => $candidate->placed_at?->toIso8601String(),
                    'status' => [
                        'name' => $candidate->status?->name,
                        'type' => $candidate->status?->type?->value,
                        'color' => $candidate->status?->color,
                    ],
                    'sub_orders' => $candidate->subOrders->map(fn ($sub): array => [
                        'number' => $sub->number,
                        'vendor' => $sub->vendor?->name ?? __('In-House'),
                        'status' => $sub->status?->name,
                        'shipments' => $sub->shipments->map(fn ($sh): array => [
                            'provider_name' => $sh->provider_name,
                            'tracking_number' => $sh->tracking_number,
                            'tracking_url' => $sh->tracking_url,
                            'shipped_at' => $sh->shipped_at?->toIso8601String(),
                        ])->values()->all(),
                    ])->values()->all(),
                    'timeline' => $candidate->statusHistories->map(fn ($h): array => [
                        'from' => $h->fromStatus?->name,
                        'to' => $h->toStatus?->name,
                        'note' => $h->note,
                        'at' => $h->created_at?->toIso8601String(),
                    ])->values()->all(),
                ];
            } else {
                $notFound = true;
            }
        }

        return Inertia::render('Storefront/TrackOrder', [
            'order' => $order,
            'not_found' => $notFound,
            'filters' => [
                'number' => $number,
                'contact' => $contact,
            ],
        ]);
    }
}
