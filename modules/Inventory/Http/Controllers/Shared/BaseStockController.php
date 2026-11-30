<?php

namespace Modules\Inventory\Http\Controllers\Shared;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Vendor;
use App\Support\Tables\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Inventory\Http\Requests\AdjustStockRequest;
use Modules\Inventory\Http\Resources\InventoryLocationResource;
use Modules\Inventory\Http\Resources\ProductStockResource;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\ProductStock;
use Modules\Inventory\Services\StockService;

abstract class BaseStockController extends AbstractInventoryController
{
    public function __construct(protected StockService $stockService) {}

    public function index(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.view', 'vendor.inventory.view');
        $vendorId = $this->currentVendorId($request);

        $query = ProductStock::query()
            ->with(['product.thumbnail', 'variation', 'location']);

        if ($vendorId !== null) {
            $query->whereHas('location', fn (Builder $q) => $q->where('vendor_id', $vendorId));
        }

        $paginator = TableQuery::for($query, $request)
            ->search(['product.name', 'product.sku', 'variation.sku', 'location.name'])
            ->sortable(['id', 'qty', 'reserved_qty', 'updated_at'], 'id', 'desc')
            ->filters([
                'location_id',
                'vendor_id' => function (Builder $q, mixed $val): void {
                    if ($this->isVendorPanel()) {
                        return;
                    }
                    if ($val === 'in_house') {
                        $q->whereHas('location', fn (Builder $loc) => $loc->whereNull('vendor_id'));
                    } else {
                        $q->whereHas('location', fn (Builder $loc) => $loc->where('vendor_id', (int) $val));
                    }
                },
                'low_stock' => function (Builder $q, mixed $val): void {
                    if ((bool) $val) {
                        $threshold = (int) setting('product.stock_threshold', 5);
                        $q->where('qty', '<=', $threshold);
                    }
                },
            ])
            ->paginate();

        $locations = InventoryLocation::query()
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
            ->orderBy('name')
            ->get();

        return Inertia::render($this->pagePrefix().'/Stock/Index', [
            'items' => ProductStockResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'locations' => InventoryLocationResource::collection($locations)->resolve($request),
                'vendors' => $this->isVendorPanel()
                    ? []
                    : Vendor::query()->select(['id', 'name'])->orderBy('name')->get(),
            ],
            'can' => [
                'adjust' => $this->isVendorPanel()
                    ? (bool) $request->user()?->can('vendor.inventory.adjust')
                    : (bool) ($request->user()?->hasAnyRole(['super-admin', 'admin']) || $request->user()?->can('inventory.adjust')),
            ],
        ]);
    }

    public function adjustForm(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.adjust', 'vendor.inventory.adjust');
        $vendorId = $this->currentVendorId($request);

        $product = null;
        if ($request->filled('product_id')) {
            $productQuery = Product::query()->with(['variations']);
            if ($vendorId !== null) {
                $productQuery->where('vendor_id', $vendorId);
            }
            $product = $productQuery->findOrFail((int) $request->input('product_id'));
        }

        $location = null;
        if ($request->filled('location_id')) {
            $locationQuery = InventoryLocation::query();
            if ($vendorId !== null) {
                $locationQuery->where('vendor_id', $vendorId);
            }
            $location = $locationQuery->findOrFail((int) $request->input('location_id'));
        }

        $variation = null;
        if ($product !== null && $request->filled('variation_id')) {
            $variation = ProductVariation::query()
                ->where('product_id', $product->id)
                ->findOrFail((int) $request->input('variation_id'));
        }

        $currentStock = null;
        if ($product !== null && $location !== null) {
            $currentStock = ProductStock::query()
                ->where('product_id', $product->id)
                ->when(
                    $variation === null,
                    fn (Builder $q) => $q->whereNull('variation_id'),
                    fn (Builder $q) => $q->where('variation_id', $variation->id),
                )
                ->where('location_id', $location->id)
                ->first();
        }

        $locations = InventoryLocation::query()
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'vendor_id']);

        $products = Product::query()
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'name', 'sku', 'vendor_id', 'type']);

        return Inertia::render($this->pagePrefix().'/Stock/Adjust', [
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'stock_qty' => (int) $product->stock_qty,
                'variations' => $product->variations->map(fn (ProductVariation $v): array => [
                    'id' => $v->id,
                    'sku' => $v->sku,
                    'stock_qty' => (int) $v->stock_qty,
                ])->all(),
            ] : null,
            'location' => $location ? InventoryLocationResource::make($location)->resolve($request) : null,
            'variation_id' => $variation?->id,
            'current_qty' => (int) ($currentStock?->qty ?? 0),
            'options' => [
                'locations' => $locations,
                'products' => $products,
                'reasons' => ['Correction', 'Count', 'Received', 'Return restock', 'Damaged', 'Theft or loss', 'Promotion or donation'],
            ],
        ]);
    }

    public function adjust(AdjustStockRequest $request): RedirectResponse
    {
        $this->authorizePanelPermission($request, 'inventory.adjust', 'vendor.inventory.adjust');
        $vendorId = $this->currentVendorId($request);

        $product = Product::query()->findOrFail((int) $request->input('product_id'));
        $location = InventoryLocation::query()->findOrFail((int) $request->input('location_id'));

        if ($vendorId !== null) {
            abort_unless((int) $product->vendor_id === $vendorId && (int) $location->vendor_id === $vendorId, 403);
        }

        $this->stockService->adjust(
            product: $product,
            variation: $request->filled('variation_id') ? (int) $request->input('variation_id') : null,
            location: $location,
            qtyChange: $request->resolvedQtyChange(),
            type: StockMovementType::Adjustment,
            note: $request->resolvedNote(),
            userId: (int) $request->user()->id,
        );

        return redirect()
            ->route($this->routePrefix().'.index')
            ->with('success', __('Stock adjusted successfully.'));
    }
}
