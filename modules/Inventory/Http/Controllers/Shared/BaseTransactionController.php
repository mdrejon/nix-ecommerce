<?php

namespace Modules\Inventory\Http\Controllers\Shared;

use App\Enums\StockMovementType;
use App\Support\Tables\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Inventory\Http\Resources\InventoryLocationResource;
use Modules\Inventory\Http\Resources\StockMovementResource;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\StockMovement;

abstract class BaseTransactionController extends AbstractInventoryController
{
    public function index(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.view', 'vendor.inventory.view');
        $vendorId = $this->currentVendorId($request);

        $query = StockMovement::query()
            ->with(['product', 'variation', 'location', 'user']);

        if ($vendorId !== null) {
            $query->whereHas('location', fn (Builder $q) => $q->where('vendor_id', $vendorId));
        }

        $paginator = TableQuery::for($query, $request)
            ->search(['note', 'product.name', 'product.sku', 'location.name'])
            ->sortable(['id', 'qty_change', 'qty_after', 'created_at'], 'id', 'desc')
            ->filters([
                'type',
                'location_id',
                'product_id',
            ])
            ->paginate();

        $locations = InventoryLocation::query()
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
            ->orderBy('name')
            ->get();

        return Inertia::render($this->pagePrefix().'/Transactions/Index', [
            'items' => StockMovementResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'types' => StockMovementType::options(),
                'locations' => InventoryLocationResource::collection($locations)->resolve($request),
            ],
        ]);
    }
}
