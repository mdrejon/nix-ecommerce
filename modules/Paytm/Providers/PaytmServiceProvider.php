<?php

namespace Modules\Paytm\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Modules\Paytm\Services\PaytmGateway;

class PaytmServiceProvider extends BaseModuleServiceProvider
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
            PaytmGateway::class,
        ];
    }
}
