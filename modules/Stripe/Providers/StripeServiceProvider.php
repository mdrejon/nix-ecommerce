<?php

namespace Modules\Stripe\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Modules\Stripe\Services\StripeGateway;

class StripeServiceProvider extends BaseModuleServiceProvider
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
            StripeGateway::class,
        ];
    }
}
