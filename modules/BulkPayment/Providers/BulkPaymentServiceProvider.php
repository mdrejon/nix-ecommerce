<?php

namespace Modules\BulkPayment\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Modules\BulkPayment\Services\BankTransferGateway;

class BulkPaymentServiceProvider extends BaseModuleServiceProvider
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
            BankTransferGateway::class,
        ];
    }
}
