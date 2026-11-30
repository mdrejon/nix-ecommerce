<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BarcodeController extends Controller
{
    public function __construct(protected SettingsRepository $settings) {}

    public function product(Request $request): Response
    {
        $isVendor = $request->is('vendor', 'vendor/*');
        $vendor = $isVendor ? $request->user()?->currentVendor() : null;

        if ($isVendor) {
            abort_if($vendor === null, 403);
            abort_unless($request->user()?->can('vendor.products.view'), 403);
        } else {
            abort_unless($request->user()?->can('products.view'), 403);
        }

        $requestedItems = $request->input('items', []);
        $labels = [];

        if (is_array($requestedItems) && $requestedItems !== []) {
            foreach ($requestedItems as $entry) {
                $qty = max(1, (int) ($entry['qty'] ?? 1));

                if (! empty($entry['variation_id'])) {
                    $variation = ProductVariation::query()
                        ->with('product:id,vendor_id,name,sku,barcode')
                        ->find((int) $entry['variation_id']);

                    if ($variation !== null && ($vendor === null || (int) $variation->product?->vendor_id === (int) $vendor->id)) {
                        $labels[] = [
                            'product_id' => $variation->product_id,
                            'variation_id' => $variation->id,
                            'name' => $variation->product?->name,
                            'sku' => $variation->sku ?? $variation->product?->sku,
                            'barcode' => $variation->barcode ?: $variation->sku ?: $variation->product?->barcode ?: $variation->product?->code,
                            'price' => $variation->effective_price,
                            'qty' => $qty,
                        ];
                    }
                } elseif (! empty($entry['product_id'])) {
                    $product = Product::query()
                        ->when($vendor !== null, fn ($q) => $q->where('vendor_id', $vendor->id))
                        ->find((int) $entry['product_id']);

                    if ($product !== null) {
                        $labels[] = [
                            'product_id' => $product->id,
                            'variation_id' => null,
                            'name' => $product->name,
                            'sku' => $product->sku,
                            'barcode' => $product->barcode ?: $product->sku ?: $product->code,
                            'price' => $product->effective_price,
                            'qty' => $qty,
                        ];
                    }
                }
            }
        }

        $products = Product::query()
            ->when($vendor !== null, fn ($q) => $q->where('vendor_id', $vendor->id))
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->with('variations:id,product_id,sku,barcode,regular_price,sale_price')
            ->latest('id')
            ->limit(25)
            ->get(['id', 'code', 'name', 'sku', 'barcode', 'regular_price', 'sale_price']);

        return Inertia::render($isVendor ? 'Vendor/Barcode/Product' : 'Admin/Barcode/Product', [
            'labels' => $labels,
            'products' => $products,
            'settings' => $this->settings->group('barcode'),
        ]);
    }

    public function settings(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('Admin/Barcode/Settings', [
            'settings' => $this->settings->group('barcode'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validated = $request->validate([
            'label_width' => ['required', 'numeric', 'min:10', 'max:300'],
            'label_height' => ['required', 'numeric', 'min:10', 'max:300'],
            'show_name' => ['boolean'],
            'show_price' => ['boolean'],
            'format' => ['required', Rule::in(['CODE128', 'EAN13', 'UPC'])],
        ]);

        foreach ($validated as $key => $value) {
            $this->settings->set("barcode.{$key}", $value);
        }

        return back()->with('success', 'Barcode settings updated.');
    }
}
