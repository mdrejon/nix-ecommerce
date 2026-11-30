<?php

namespace Modules\Inventory\Http\Controllers\Shared;

use App\Enums\PaymentTerms;
use App\Enums\PurchaseStatus;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\Tables\TableQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Inventory\Http\Requests\ReceivePurchaseOrderRequest;
use Modules\Inventory\Http\Requests\SavePurchaseOrderRequest;
use Modules\Inventory\Http\Resources\PurchaseOrderResource;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\PurchaseOrder;
use Modules\Inventory\Models\Supplier;
use Modules\Inventory\Services\PurchaseOrderService;

abstract class BasePurchaseOrderController extends AbstractInventoryController
{
    public function __construct(protected PurchaseOrderService $purchases) {}

    public function index(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.purchases.view', 'vendor.inventory.purchases.manage');
        $vendorId = $this->currentVendorId($request);

        $query = PurchaseOrder::query()
            ->with(['supplier', 'location', 'vendor', 'createdBy'])
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId));

        $paginator = TableQuery::for($query, $request)
            ->search(['number', 'tracking_number', 'supplier.name', 'location.name'])
            ->sortable(['id', 'number', 'purchase_date', 'grand_total', 'created_at'], 'id', 'desc')
            ->filters(['status', 'supplier_id', 'location_id'])
            ->paginate();

        $user = $request->user();
        $canManage = $this->isVendorPanel()
            ? (bool) $user?->can('vendor.inventory.purchases.manage')
            : (bool) ($user?->hasAnyRole(['super-admin', 'admin']) || $user?->can('inventory.purchases.manage'));

        return Inertia::render($this->pagePrefix().'/Purchases/Index', [
            'items' => PurchaseOrderResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'statuses' => PurchaseStatus::options(),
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
        $this->authorizePanelPermission($request, 'inventory.purchases.manage', 'vendor.inventory.purchases.manage');

        return Inertia::render($this->pagePrefix().'/Purchases/Form', [
            'item' => null,
            'options' => $this->formOptions($this->currentVendorId($request)),
        ]);
    }

    public function store(SavePurchaseOrderRequest $request): RedirectResponse
    {
        $this->authorizePanelPermission($request, 'inventory.purchases.manage', 'vendor.inventory.purchases.manage');
        $vendorId = $this->currentVendorId($request);

        $po = $this->purchases->create($request->validated(), $vendorId, $request->user());

        return redirect()
            ->route($this->routePrefix().'.purchases.show', $po->id)
            ->with('success', __('Purchase order :number created.', ['number' => $po->number]));
    }

    public function show(Request $request, PurchaseOrder $purchase): Response
    {
        $this->authorizeModel($request, 'view', $purchase);
        $purchase->load(['supplier', 'location', 'vendor', 'items.product', 'items.variation', 'createdBy']);

        return Inertia::render($this->pagePrefix().'/Purchases/Show', [
            'item' => PurchaseOrderResource::make($purchase)->resolve($request),
        ]);
    }

    public function edit(Request $request, PurchaseOrder $purchase): Response
    {
        $this->authorizeModel($request, 'update', $purchase);
        $purchase->load(['supplier', 'location', 'vendor', 'items.product', 'items.variation']);

        return Inertia::render($this->pagePrefix().'/Purchases/Form', [
            'item' => PurchaseOrderResource::make($purchase)->resolve($request),
            'options' => $this->formOptions($this->currentVendorId($request)),
        ]);
    }

    public function update(SavePurchaseOrderRequest $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $purchase);
        $this->purchases->update($purchase, $request->validated());

        return redirect()
            ->route($this->routePrefix().'.purchases.show', $purchase->id)
            ->with('success', __('Purchase order updated.'));
    }

    public function markOrdered(Request $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $purchase);
        $this->purchases->markOrdered($purchase);

        return back()->with('success', __('Purchase order marked as ordered.'));
    }

    public function receiveForm(Request $request, PurchaseOrder $purchase): Response
    {
        $this->authorizeModel($request, 'update', $purchase);
        $purchase->load(['supplier', 'location', 'items.product', 'items.variation']);

        return Inertia::render($this->pagePrefix().'/Purchases/Receive', [
            'item' => PurchaseOrderResource::make($purchase)->resolve($request),
        ]);
    }

    public function receive(ReceivePurchaseOrderRequest $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $purchase);
        $this->purchases->receive($purchase, $request->validated('items'), $request->user());

        return redirect()
            ->route($this->routePrefix().'.purchases.show', $purchase->id)
            ->with('success', __('Purchase order stock received.'));
    }

    public function cancel(Request $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $purchase);
        $this->purchases->cancel($purchase);

        return back()->with('success', __('Purchase order cancelled.'));
    }

    public function print(Request $request, PurchaseOrder $purchase): HttpResponse
    {
        $this->authorizeModel($request, 'view', $purchase);
        $purchase->load(['supplier', 'location', 'vendor', 'items.product', 'items.variation', 'createdBy']);

        $pdf = Pdf::loadView('inventory::pdf.purchase-order', [
            'purchase' => $purchase,
            'siteName' => (string) setting('general.site_name', config('app.name', 'NIX eCommerce')),
        ]);

        return $pdf->stream($purchase->number.'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(?int $vendorId): array
    {
        return [
            'vendors' => $this->isVendorPanel() ? [] : Vendor::query()->select(['id', 'name'])->orderBy('name')->get(),
            'suppliers' => Supplier::query()
                ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'vendor_id']),
            'locations' => InventoryLocation::query()
                ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'vendor_id']),
            'products' => Product::query()
                ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId))
                ->orderBy('name')
                ->limit(100)
                ->get(['id', 'name', 'sku', 'cost_price', 'vendor_id']),
            'payment_terms' => PaymentTerms::options(),
        ];
    }
}
