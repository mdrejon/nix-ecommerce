<?php

namespace Modules\CashOnDelivery\Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;
use Modules\CashOnDelivery\Services\CashOnDeliveryGateway;

class CashOnDeliverySeeder extends Seeder
{
    public function run(): void
    {
        PaymentGateway::query()->firstOrCreate(
            ['code' => CashOnDeliveryGateway::CODE],
            [
                'name' => 'Cash on Delivery',
                'module' => 'CashOnDelivery',
                'is_active' => true,
                'is_sandbox' => false,
                'credentials' => [],
                'instructions' => 'Pay in cash when your order arrives.',
                'sort_order' => 1,
            ]
        );
    }
}
