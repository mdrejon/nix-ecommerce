<?php

namespace Modules\Inventory\Http\Controllers\Shared;

use App\Models\Vendor;
use App\Support\Tables\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;
use Modules\Inventory\Http\Requests\SaveSupplierRequest;
use Modules\Inventory\Http\Resources\SupplierResource;
use Modules\Inventory\Models\Supplier;

abstract class BaseSupplierController extends AbstractInventoryController
{
    public function index(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.suppliers.view', 'vendor.inventory.suppliers.manage');
        $vendorId = $this->currentVendorId($request);

        $query = Supplier::query()
            ->with('vendor')
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId));

        $paginator = TableQuery::for($query, $request)
            ->search(['name', 'company_name', 'email', 'phone', 'city'])
            ->sortable(['id', 'name', 'is_active', 'created_at'], 'id', 'desc')
            ->filters(['is_active'])
            ->paginate();

        $user = $request->user();
        $canManage = $this->isVendorPanel()
            ? (bool) $user?->can('vendor.inventory.suppliers.manage')
            : (bool) ($user?->hasAnyRole(['super-admin', 'admin']) || $user?->can('inventory.suppliers.manage'));

        return Inertia::render($this->pagePrefix().'/Suppliers/Index', [
            'items' => SupplierResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [],
            'can' => [
                'create' => $canManage,
                'edit' => $canManage,
                'delete' => $canManage,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.suppliers.manage', 'vendor.inventory.suppliers.manage');

        return Inertia::render($this->pagePrefix().'/Suppliers/Form', [
            'item' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(SaveSupplierRequest $request): RedirectResponse
    {
        $this->authorizePanelPermission($request, 'inventory.suppliers.manage', 'vendor.inventory.suppliers.manage');
        $vendorId = $this->isVendorPanel()
            ? $this->currentVendorId($request)
            : ($request->filled('vendor_id') ? (int) $request->input('vendor_id') : null);

        $data = $request->validated();
        $data['vendor_id'] = $vendorId;
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        Supplier::query()->create($data);

        return redirect()
            ->route($this->routePrefix().'.suppliers.index')
            ->with('success', __('Supplier created.'));
    }

    public function edit(Request $request, Supplier $supplier): Response
    {
        $this->authorizeModel($request, 'update', $supplier);

        return Inertia::render($this->pagePrefix().'/Suppliers/Form', [
            'item' => SupplierResource::make($supplier)->resolve($request),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(SaveSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $supplier);

        $data = $request->validated();
        unset($data['vendor_id']);
        $supplier->update($data);

        return redirect()
            ->route($this->routePrefix().'.suppliers.index')
            ->with('success', __('Supplier updated.'));
    }

    public function destroy(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorizeModel($request, 'delete', $supplier);

        if ($supplier->purchaseOrders()->exists()) {
            throw ValidationException::withMessages([
                'supplier' => __('Cannot delete a supplier linked to purchase orders.'),
            ]);
        }

        $supplier->delete();

        return redirect()
            ->route($this->routePrefix().'.suppliers.index')
            ->with('success', __('Supplier deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'vendors' => $this->isVendorPanel() ? [] : Vendor::query()->select(['id', 'name'])->orderBy('name')->get(),
            'countries' => Country::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'iso2']),
        ];
    }
}
