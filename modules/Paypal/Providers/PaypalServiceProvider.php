<?php

namespace Modules\Paypal\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Modules\Paypal\Services\PaypalGateway;

class PaypalServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        //
    }

    public function menu(MenuRegistry $menu): void
    {
        //
    }

    /**
     * @return array<int, class-string>
     */
    public function paymentGateways(): array
    {
        return [
            PaypalGateway::class,
        ];
    }
}
