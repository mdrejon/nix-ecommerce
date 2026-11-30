<?php

namespace Modules\Shipping\Providers;

use App\Contracts\ShippingCalculator;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use App\Support\Settings\SettingsRepository;
use Modules\Shipping\Services\ZoneShippingCalculator;

class ShippingServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->bind(ShippingCalculator::class, ZoneShippingCalculator::class);
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'configurations.shipping',
            'parent' => 'configurations',
            'label' => 'Shipping',
            'route' => 'admin.shipping.index',
            'active' => 'admin.shipping.*',
            'permission' => 'settings.view',
            'order' => 55,
        ]);

        if ((bool) app(SettingsRepository::class)->get('shipping.vendor_methods', false)) {
            $menu->add('vendor', [
                'key' => 'shipping',
                'label' => 'Shipping',
                'icon' => 'fas fa-truck',
                'route' => 'vendor.shipping.index',
                'active' => 'vendor.shipping.*',
                'order' => 150,
            ]);
        }
    }
}
