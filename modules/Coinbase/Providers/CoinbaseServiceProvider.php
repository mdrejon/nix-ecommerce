<?php

namespace Modules\Coinbase\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Modules\Coinbase\Services\CoinbaseGateway;

class CoinbaseServiceProvider extends BaseModuleServiceProvider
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
            CoinbaseGateway::class,
        ];
    }
}
