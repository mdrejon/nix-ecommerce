<?php

namespace Modules\Inventory\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class AbstractInventoryController extends Controller
{
    abstract protected function isVendorPanel(): bool;

    protected function pagePrefix(): string
    {
        return $this->isVendorPanel() ? 'Inventory::Vendor' : 'Inventory::Admin';
    }

    protected function routePrefix(): string
    {
        return $this->isVendorPanel() ? 'vendor.inventory' : 'admin.inventory';
    }

    protected function authorizePanelPermission(Request $request, string $adminPermission, string $vendorPermission): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($this->isVendorPanel()) {
            $vendor = $user->currentVendor();
            abort_unless($vendor !== null && $user->can($vendorPermission), 403);

            return;
        }

        abort_unless($user->hasAnyRole(['super-admin', 'admin']) || $user->can($adminPermission), 403);
    }

    protected function currentVendorId(Request $request): ?int
    {
        if (! $this->isVendorPanel()) {
            return null;
        }

        $vendor = $request->user()?->currentVendor();
        abort_if($vendor === null, 403);

        return (int) $vendor->id;
    }

    protected function authorizeModel(Request $request, string $ability, Model $record): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        if ($this->isVendorPanel()) {
            $vendorId = $this->currentVendorId($request);
            abort_unless((int) $record->getAttribute('vendor_id') === $vendorId, 403);
        }

        abort_unless($user->can($ability, $record), 403);
    }
}
