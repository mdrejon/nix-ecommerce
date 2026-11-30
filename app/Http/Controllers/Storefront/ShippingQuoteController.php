<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\ShippingCalculator;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Storefront\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingQuoteController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected ShippingCalculator $shippingCalculator,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $address = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'zip' => ['nullable', 'string', 'max:20'],
        ]);

        $summary = $this->cartService->summary(request: $request);
        $productIds = [];
        foreach ($summary['groups'] as $group) {
            foreach ($group['items'] as $item) {
                $productIds[] = (int) $item['product_id'];
            }
        }

        $productMeta = $productIds === []
            ? collect()
            : Product::query()
                ->whereIn('id', array_unique($productIds))
                ->get(['id', 'weight', 'shipping_class_id'])
                ->keyBy('id');

        $freeVendors = (array) ($summary['free_shipping_vendor_ids'] ?? []);
        $quotesByGroup = [];

        foreach ($summary['groups'] as $group) {
            $groupItems = array_map(function (array $item) use ($productMeta): array {
                $meta = $productMeta->get($item['product_id']);
                $item['weight'] = (float) ($meta?->weight ?? 0);
                $item['shipping_class_id'] = $meta?->shipping_class_id ? (int) $meta->shipping_class_id : null;

                return $item;
            }, $group['items']);

            $groupPayload = [
                'vendor_id' => $group['vendor_id'],
                'subtotal' => $group['subtotal'],
                'discount' => $group['discount'] ?? 0.0,
                'items' => $groupItems,
                'free_shipping_coupon' => in_array($group['vendor_id'], $freeVendors, true),
            ];

            $methods = $this->shippingCalculator->methodsFor($groupPayload, $address, [
                'free_shipping_vendor_ids' => $freeVendors,
            ]);

            $quotesByGroup[] = [
                'vendor_id' => $group['vendor_id'],
                'vendor' => $group['vendor'],
                'methods' => $methods->values()->all(),
            ];
        }

        return response()->json([
            'groups' => $quotesByGroup,
        ]);
    }
}
