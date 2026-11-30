<?php

namespace Modules\B2B\Providers;

use App\Contracts\PriceResolver;
use App\Enums\Panel;
use App\Events\Catalog\ProductSaved;
use App\Models\Product;
use App\Models\Role;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Modules\B2B\Listeners\SyncProductTiersOnProductSaved;
use Modules\B2B\Models\ProductPriceTier;
use Modules\B2B\Models\QuoteRequest;
use Modules\B2B\Services\B2bPriceResolver;
use Modules\B2B\Services\B2bService;
use Throwable;

class B2bServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(B2bService::class);
        $this->app->bind(PriceResolver::class, B2bPriceResolver::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'product_price_tier' => ProductPriceTier::class,
            'quote_request' => QuoteRequest::class,
        ]);

        Product::resolveRelationUsing('priceTiers', fn (Product $product): HasMany => $product->hasMany(ProductPriceTier::class));

        Event::listen(ProductSaved::class, SyncProductTiersOnProductSaved::class);

        parent::boot();
    }

    public function onEnable(): void
    {
        try {
            if (Schema::hasTable('roles')) {
                Role::firstOrCreate(
                    ['name' => 'b2b-customer', 'guard_name' => 'web'],
                    ['display_name' => 'B2B Customer', 'panel' => Panel::Storefront, 'is_system' => false],
                );
            }
        } catch (Throwable) {
            // DB may be offline during CLI enable.
        }
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'b2b.view',
            'b2b.manage',
        ];
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'b2b_quotes',
            'label' => 'B2B Quotes',
            'icon' => 'fas fa-handshake',
            'route' => 'admin.b2b.quotes.index',
            'active' => 'admin.b2b.*',
            'permission' => 'b2b.view',
            'order' => 138,
        ]);

        $menu->add('vendor', [
            'key' => 'b2b_quotes',
            'label' => 'B2B Quotes',
            'icon' => 'fas fa-handshake',
            'route' => 'vendor.b2b.quotes.index',
            'active' => 'vendor.b2b.*',
            'permission' => 'vendor.products.view',
            'order' => 138,
        ]);
    }
}
