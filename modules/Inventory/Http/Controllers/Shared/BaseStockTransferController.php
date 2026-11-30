<?php

namespace Modules\Inventory\Http\Controllers\Shared;

use App\Enums\TransferStatusInv;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\Tables\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Inventory\Http\Requests\ReceiveStockTransferRequest;
use Modules\Inventory\Http\Requests\SaveStockTransferRequest;
use Modules\Inventory\Http\Resources\StockTransferResource;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\StockTransfer;
use Modules\Inventory\Services\StockTransferService;

abstract class BaseStockTransferController extends AbstractInventoryController
{
    public function __construct(protected StockTransferService $transfers) {}

    public function index(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.transfers.view', 'vendor.inventory.transfers.manage');
        $vendorId = $this->currentVendorId($request);

        $query = StockTransfer::query()
            ->with(['fromLocation', 'toLocation', 'vendor', 'createdBy'])
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId));

        $paginator = TableQuery::for($query, $request)
            ->search(['number', 'tracking_number', 'fromLocation.name', 'toLocation.name'])
            ->sortable(['id', 'number', 'shipped_at', 'received_at', 'created_at'], 'id', 'desc')
            ->filters(['status', 'from_location_id', 'to_location_id'])
            ->paginate();

        $user = $request->user();
        $canManage = $this->isVendorPanel()
            ? (bool) $user?->can('vendor.inventory.transfers.manage')
            : (bool) ($user?->hasAnyRole(['super-admin', 'admin']) || $user?->can('inventory.transfers.manage'));

        return Inertia::render($this->pagePrefix().'/Transfers/Index', [
            'items' => StockTransferResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'statuses' => TransferStatusInv::options(),
            ],
            'can' => [
                'create' => $canManage,
                'edit' => $canManage,
                'receive' => $canManage,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.transfers.manage', 'vendor.inventory.transfers.manage');

        return Inertia::render($this->pagePrefix().'/Transfers/Form', [
            'item' => null,
            'options' => $this->formOptions($this->currentVendorId($request)),
        ]);
    }

    public function store(SaveStockTransferRequest $request): RedirectResponse
    {
        $this->authorizePanelPermission($request, 'inventory.transfers.manage', 'vendor.inventory.transfers.manage');
        $vendorId = $this->currentVendorId($request);

        $transfer = $this->transfers->create($request->validated(), $vendorId, $request->user());

        return redirect()
            ->route($this->routePrefix().'.transfers.show', $transfer->id)
            ->with('success', __('Stock transfer :number created.', ['number' => $transfer->number]));
    }

    public function show(Request $request, StockTransfer $transfer): Response
    {
        $this->authorizeModel($request, 'view', $transfer);
        $transfer->load(['fromLocation', 'toLocation', 'vendor', 'items.product', 'items.variation', 'createdBy']);

        return Inertia::render($this->pagePrefix().'/Transfers/Show', [
            'item' => StockTransferResource::make($transfer)->resolve($request),
        ]);
    }

    public function edit(Request $request, StockTransfer $transfer): Response
    {
        $this->authorizeModel($request, 'update', $transfer);
        $transfer->load(['fromLocation', 'toLocation', 'items.product', 'items.variation']);

        return Inertia::render($this->pagePrefix().'/Transfers/Form', [
            'item' => StockTransferResource::make($transfer)->resolve($request),
            'options' => $this->formOptions($this->currentVendorId($request)),
        ]);
    }

    public function update(SaveStockTransferRequest $request, StockTransfer $transfer): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $transfer);
        $this->transfers->update($transfer, $request->validated());

        return redirect()
            ->route($this->routePrefix().'.transfers.show', $transfer->id)
            ->with('success', __('Stock transfer updated.'));
    }

    public function ship(Request $request, StockTransfer $transfer): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $transfer);
        $this->transfers->ship($transfer, $request->user());

        return back()->with('success', __('Stock transfer shipped.'));
    }

    public function receiveForm(Request $request, StockTransfer $transfer): Response
    {
        $this->authorizeModel($request, 'update', $transfer);
        $transfer->load(['fromLocation', 'toLocation', 'items.product', 'items.variation']);

        return Inertia::render($this->pagePrefix().'/Transfers/Receive', [
            'item' => StockTransferResource::make($transfer)->resolve($request),
        ]);
    }

    public function receive(ReceiveStockTransferRequest $request, StockTransfer $transfer): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $transfer);
        $items = $request->validated('items');
        $this->transfers->receive($transfer, is_array($items) ? $items : null, $request->user());

        return redirect()
            ->route($this->routePrefix().'.transfers.show', $transfer->id)
            ->with('success', __('Stock transfer received.'));
    }

    public function cancel(Request $request, StockTransfer $transfer): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $transfer);
        $this->transfers->cancel($transfer, $request->user());

        return back()->with('success', __('Stock transfer cancelled.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(?int $vendorId): array
    {
        return [
            'vendors' => $this->isVendorPanel() ? [] : Vendor::query()->select(['id', 'name'])->orderBy('name')->get(),
            'locations' => InventoryLocation::query()
                ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'vendor_id']),
            'products' => Product::query()
                ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
                ->orderBy('name')
                ->limit(100)
                ->get(['id', 'name', 'sku', 'vendor_id']),
        ];
    }
}
