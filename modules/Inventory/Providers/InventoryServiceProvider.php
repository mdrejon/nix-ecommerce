<?php

namespace Modules\Inventory\Providers;

use App\Contracts\StockKeeper;
use App\Enums\ProductType;
use App\Events\Payments\PaymentSucceeded;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Vendor;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use App\Support\SchemaState;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Modules\Inventory\Console\Commands\InventoryBootstrapCommand;
use Modules\Inventory\Listeners\DeductStockOnPaymentSucceeded;
use Modules\Inventory\Models\InventoryLocation;
use Modules\Inventory\Models\ProductStock;
use Modules\Inventory\Models\PurchaseOrder;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Models\StockTransfer;
use Modules\Inventory\Models\Supplier;
use Modules\Inventory\Policies\LocationPolicy;
use Modules\Inventory\Policies\PurchaseOrderPolicy;
use Modules\Inventory\Policies\StockTransferPolicy;
use Modules\Inventory\Policies\SupplierPolicy;
use Modules\Inventory\Services\PurchaseOrderService;
use Modules\Inventory\Services\StockService;
use Modules\Inventory\Services\StockTransferService;
use Throwable;

class InventoryServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StockService::class);
        $this->app->singleton(PurchaseOrderService::class);
        $this->app->singleton(StockTransferService::class);
        $this->app->bind(StockKeeper::class, StockService::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'inventory_location' => InventoryLocation::class,
            'product_stock' => ProductStock::class,
            'stock_movement' => StockMovement::class,
            'supplier' => Supplier::class,
            'purchase_order' => PurchaseOrder::class,
            'stock_transfer' => StockTransfer::class,
        ]);

        Product::resolveRelationUsing('stocks', fn (Product $product): HasMany => $product->hasMany(ProductStock::class));
        ProductVariation::resolveRelationUsing('stocks', fn (ProductVariation $variation): HasMany => $variation->hasMany(ProductStock::class, 'variation_id'));
        Vendor::resolveRelationUsing('inventoryLocations', fn (Vendor $vendor): HasMany => $vendor->hasMany(InventoryLocation::class));

        Gate::policy(InventoryLocation::class, LocationPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(PurchaseOrder::class, PurchaseOrderPolicy::class);
        Gate::policy(StockTransfer::class, StockTransferPolicy::class);

        $root = $this->modulePath();
        if (is_dir($views = $root.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views')) {
            $this->loadViewsFrom($views, 'inventory');
        }

        $this->commands([
            InventoryBootstrapCommand::class,
        ]);

        Event::listen(PaymentSucceeded::class, DeductStockOnPaymentSucceeded::class);

        $this->registerProductStockInitializers();

        parent::boot();
    }

    public function onEnable(): void
    {
        try {
            if (SchemaState::hasTable('inventory_locations') && SchemaState::hasTable('product_stocks')) {
                Artisan::call('inventory:bootstrap');
            }
        } catch (Throwable) {
            // Database may be offline when enabling from CLI outside a running DB session.
        }
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'inventory.view',
            'inventory.adjust',
            'inventory.locations.view',
            'inventory.locations.manage',
            'inventory.suppliers.view',
            'inventory.suppliers.manage',
            'inventory.purchases.view',
            'inventory.purchases.manage',
            'inventory.transfers.view',
            'inventory.transfers.manage',
            'inventory.settings.manage',
            'vendor.inventory.view',
            'vendor.inventory.adjust',
            'vendor.inventory.locations.manage',
            'vendor.inventory.suppliers.manage',
            'vendor.inventory.purchases.manage',
            'vendor.inventory.transfers.manage',
        ];
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'inventory',
            'label' => 'Inventory',
            'icon' => 'fas fa-table',
            'order' => 35,
        ]);

        $menu->add('admin', [
            'key' => 'inventory.locations',
            'parent' => 'inventory',
            'label' => 'Location',
            'route' => 'admin.inventory.locations.index',
            'active' => 'admin.inventory.locations.*',
            'permission' => 'inventory.locations.view',
            'order' => 10,
        ]);

        $menu->add('admin', [
            'key' => 'inventory.suppliers',
            'parent' => 'inventory',
            'label' => 'Supplier',
            'route' => 'admin.inventory.suppliers.index',
            'active' => 'admin.inventory.suppliers.*',
            'permission' => 'inventory.suppliers.view',
            'order' => 20,
        ]);

        $menu->add('admin', [
            'key' => 'inventory.purchases',
            'parent' => 'inventory',
            'label' => 'Purchase Order',
            'route' => 'admin.inventory.purchases.index',
            'active' => 'admin.inventory.purchases.*',
            'permission' => 'inventory.purchases.view',
            'order' => 30,
        ]);

        $menu->add('admin', [
            'key' => 'inventory.stock',
            'parent' => 'inventory',
            'label' => 'Stock',
            'route' => 'admin.inventory.index',
            'active' => 'admin.inventory.index',
            'permission' => 'inventory.view',
            'order' => 40,
        ]);

        $menu->add('admin', [
            'key' => 'inventory.transfers',
            'parent' => 'inventory',
            'label' => 'Transfer',
            'route' => 'admin.inventory.transfers.index',
            'active' => 'admin.inventory.transfers.*',
            'permission' => 'inventory.transfers.view',
            'order' => 50,
        ]);

        $menu->add('admin', [
            'key' => 'inventory.transactions',
            'parent' => 'inventory',
            'label' => 'Transaction',
            'route' => 'admin.inventory.transactions.index',
            'active' => 'admin.inventory.transactions.*',
            'permission' => 'inventory.view',
            'order' => 60,
        ]);

        $menu->add('admin', [
            'key' => 'inventory.settings',
            'parent' => 'inventory',
            'label' => 'Settings',
            'route' => 'admin.inventory.settings.edit',
            'active' => 'admin.inventory.settings.*',
            'permission' => 'inventory.settings.manage',
            'order' => 70,
        ]);

        // Vendor sidebar menu
        $menu->add('vendor', [
            'key' => 'inventory',
            'label' => 'Inventory',
            'icon' => 'fas fa-table',
            'order' => 45,
        ]);

        $menu->add('vendor', [
            'key' => 'inventory.locations',
            'parent' => 'inventory',
            'label' => 'Location',
            'route' => 'vendor.inventory.locations.index',
            'active' => 'vendor.inventory.locations.*',
            'permission' => 'vendor.inventory.locations.manage',
            'order' => 10,
        ]);

        $menu->add('vendor', [
            'key' => 'inventory.suppliers',
            'parent' => 'inventory',
            'label' => 'Supplier',
            'route' => 'vendor.inventory.suppliers.index',
            'active' => 'vendor.inventory.suppliers.*',
            'permission' => 'vendor.inventory.suppliers.manage',
            'order' => 20,
        ]);

        $menu->add('vendor', [
            'key' => 'inventory.purchases',
            'parent' => 'inventory',
            'label' => 'Purchase Order',
            'route' => 'vendor.inventory.purchases.index',
            'active' => 'vendor.inventory.purchases.*',
            'permission' => 'vendor.inventory.purchases.manage',
            'order' => 30,
        ]);

        $menu->add('vendor', [
            'key' => 'inventory.stock',
            'parent' => 'inventory',
            'label' => 'Stock',
            'route' => 'vendor.inventory.index',
            'active' => 'vendor.inventory.index',
            'permission' => 'vendor.inventory.view',
            'order' => 40,
        ]);

        $menu->add('vendor', [
            'key' => 'inventory.transfers',
            'parent' => 'inventory',
            'label' => 'Transfer',
            'route' => 'vendor.inventory.transfers.index',
            'active' => 'vendor.inventory.transfers.*',
            'permission' => 'vendor.inventory.transfers.manage',
            'order' => 50,
        ]);

        $menu->add('vendor', [
            'key' => 'inventory.transactions',
            'parent' => 'inventory',
            'label' => 'Transaction',
            'route' => 'vendor.inventory.transactions.index',
            'active' => 'vendor.inventory.transactions.*',
            'permission' => 'vendor.inventory.view',
            'order' => 60,
        ]);
    }

    protected function registerProductStockInitializers(): void
    {
        Product::created(function (Product $product): void {
            if ($product->type === ProductType::Variable || ! $product->manage_stock) {
                return;
            }

            if (! SchemaState::hasTable('inventory_locations') || ! SchemaState::hasTable('product_stocks')) {
                return;
            }

            $exists = ProductStock::query()
                ->where('product_id', $product->id)
                ->whereNull('variation_id')
                ->exists();

            if ($exists) {
                return;
            }

            $location = app(StockService::class)->ensureDefaultLocation(
                $product->vendor_id !== null ? (int) $product->vendor_id : null
            );

            ProductStock::query()->create([
                'product_id' => $product->id,
                'variation_id' => null,
                'location_id' => $location->id,
                'qty' => (int) $product->stock_qty,
                'reserved_qty' => 0,
            ]);
        });

        ProductVariation::created(function (ProductVariation $variation): void {
            if (! SchemaState::hasTable('inventory_locations') || ! SchemaState::hasTable('product_stocks')) {
                return;
            }

            $product = $variation->product;
            if ($product === null || ! $product->manage_stock) {
                return;
            }

            $exists = ProductStock::query()
                ->where('product_id', $variation->product_id)
                ->where('variation_id', $variation->id)
                ->exists();

            if ($exists) {
                return;
            }

            $location = app(StockService::class)->ensureDefaultLocation(
                $product->vendor_id !== null ? (int) $product->vendor_id : null
            );

            ProductStock::query()->create([
                'product_id' => $variation->product_id,
                'variation_id' => $variation->id,
                'location_id' => $location->id,
                'qty' => (int) $variation->stock_qty,
                'reserved_qty' => 0,
            ]);
        });

        Vendor::created(function (Vendor $vendor): void {
            if (! SchemaState::hasTable('inventory_locations')) {
                return;
            }

            app(StockService::class)->ensureDefaultLocation((int) $vendor->id);
        });
    }
}
