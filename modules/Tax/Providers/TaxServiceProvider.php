<?php

namespace Modules\Tax\Providers;

use App\Contracts\TaxCalculator;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Modules\Tax\Services\RateTaxCalculator;

class TaxServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        parent::register();

        $this->app->bind(TaxCalculator::class, RateTaxCalculator::class);
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'configurations.taxes',
            'parent' => 'configurations',
            'label' => 'Taxes',
            'route' => 'admin.taxes.index',
            'active' => 'admin.taxes.*',
            'permission' => 'settings.view',
            'order' => 60,
        ]);
    }
}
