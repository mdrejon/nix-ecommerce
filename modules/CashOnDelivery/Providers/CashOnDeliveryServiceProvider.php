<?php

namespace Modules\CashOnDelivery\Providers;

use App\Events\Orders\OrderStatusChanged;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Support\Facades\Event;
use Modules\CashOnDelivery\Listeners\MarkCodOrderPaidOnDelivery;
use Modules\CashOnDelivery\Services\CashOnDeliveryGateway;

class CashOnDeliveryServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(OrderStatusChanged::class, MarkCodOrderPaidOnDelivery::class);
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
            CashOnDeliveryGateway::class,
        ];
    }
}
