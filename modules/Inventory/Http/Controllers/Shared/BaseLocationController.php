<?php

namespace Modules\Inventory\Http\Controllers\Shared;

use App\Models\Vendor;
use App\Support\Tables\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\GeoLocale\Models\Country;
use Modules\Inventory\Http\Requests\SaveLocationRequest;
use Modules\Inventory\Http\Resources\InventoryLocationResource;
use Modules\Inventory\Models\InventoryLocation;

abstract class BaseLocationController extends AbstractInventoryController
{
    public function index(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.locations.view', 'vendor.inventory.locations.manage');
        $vendorId = $this->currentVendorId($request);

        $query = InventoryLocation::query()
            ->with('vendor')
            ->withCount('stocks')
            ->when($vendorId !== null, fn (Builder $q) => $q->where('vendor_id', $vendorId));

        $paginator = TableQuery::for($query, $request)
            ->search(['name', 'slug', 'email', 'phone', 'city_name'])
            ->sortable(['id', 'name', 'is_default', 'is_active', 'created_at'], 'id', 'desc')
            ->filters([
                'is_active',
                'vendor_id' => function (Builder $q, mixed $val): void {
                    if ($this->isVendorPanel()) {
                        return;
                    }
                    $val === 'in_house' ? $q->whereNull('vendor_id') : $q->where('vendor_id', (int) $val);
                },
            ])
            ->paginate();

        $user = $request->user();
        $canManage = $this->isVendorPanel()
            ? (bool) $user?->can('vendor.inventory.locations.manage')
            : (bool) ($user?->hasAnyRole(['super-admin', 'admin']) || $user?->can('inventory.locations.manage'));

        return Inertia::render($this->pagePrefix().'/Locations/Index', [
            'items' => InventoryLocationResource::collection($paginator),
            'filters' => $request->only(['search', 'sort', 'direction', 'per_page', 'filter']),
            'options' => [
                'vendors' => $this->isVendorPanel() ? [] : Vendor::query()->select(['id', 'name'])->orderBy('name')->get(),
            ],
            'can' => [
                'create' => $canManage,
                'edit' => $canManage,
                'delete' => $canManage,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizePanelPermission($request, 'inventory.locations.manage', 'vendor.inventory.locations.manage');

        return Inertia::render($this->pagePrefix().'/Locations/Form', [
            'item' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(SaveLocationRequest $request): RedirectResponse
    {
        $this->authorizePanelPermission($request, 'inventory.locations.manage', 'vendor.inventory.locations.manage');
        $vendorId = $this->isVendorPanel()
            ? $this->currentVendorId($request)
            : ($request->filled('vendor_id') ? (int) $request->input('vendor_id') : null);

        $data = $request->validated();
        $data['vendor_id'] = $vendorId;
        $data['is_default'] = (bool) ($data['is_default'] ?? false);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        $data['slug'] = ! empty($data['slug'])
            ? InventoryLocation::generateUniqueSlug((string) $data['slug'], $vendorId)
            : InventoryLocation::generateUniqueSlug((string) $data['name'], $vendorId);

        DB::transaction(function () use ($data, $vendorId): void {
            if ($data['is_default']) {
                InventoryLocation::query()->forVendor($vendorId)->update(['is_default' => false]);
            }

            InventoryLocation::query()->create($data);
        });

        return redirect()
            ->route($this->routePrefix().'.locations.index')
            ->with('success', __('Inventory location created.'));
    }

    public function edit(Request $request, InventoryLocation $location): Response
    {
        $this->authorizeModel($request, 'update', $location);

        return Inertia::render($this->pagePrefix().'/Locations/Form', [
            'item' => InventoryLocationResource::make($location)->resolve($request),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(SaveLocationRequest $request, InventoryLocation $location): RedirectResponse
    {
        $this->authorizeModel($request, 'update', $location);
        $vendorId = $location->vendor_id !== null ? (int) $location->vendor_id : null;

        $data = $request->validated();
        unset($data['vendor_id']);

        if (! empty($data['slug'])) {
            $data['slug'] = InventoryLocation::generateUniqueSlug((string) $data['slug'], $vendorId, $location->id);
        }

        $isDefault = array_key_exists('is_default', $data) ? (bool) $data['is_default'] : $location->is_default;

        DB::transaction(function () use ($location, $data, $vendorId, $isDefault): void {
            if ($isDefault) {
                InventoryLocation::query()
                    ->forVendor($vendorId)
                    ->where('id', '!=', $location->id)
                    ->update(['is_default' => false]);
            }

            $location->update($data);
        });

        return redirect()
            ->route($this->routePrefix().'.locations.index')
            ->with('success', __('Inventory location updated.'));
    }

    public function destroy(Request $request, InventoryLocation $location): RedirectResponse
    {
        $this->authorizeModel($request, 'delete', $location);

        if ($location->is_default) {
            throw ValidationException::withMessages([
                'location' => __('The default location cannot be deleted.'),
            ]);
        }

        if ($location->stocks()->where('qty', '!=', 0)->exists() || $location->movements()->exists()) {
            throw ValidationException::withMessages([
                'location' => __('Cannot delete a location that has stock or movement history.'),
            ]);
        }

        $location->delete();

        return redirect()
            ->route($this->routePrefix().'.locations.index')
            ->with('success', __('Inventory location deleted.'));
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
