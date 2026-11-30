<?php

namespace Modules\Paypal\Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;
use Modules\Paypal\Services\PaypalGateway;

class PaypalSeeder extends Seeder
{
    public function run(): void
    {
        PaymentGateway::query()->firstOrCreate(
            ['code' => PaypalGateway::CODE],
            [
                'name' => 'PayPal',
                'module' => 'Paypal',
                'is_active' => false,
                'is_sandbox' => true,
                'credentials' => [
                    'client_id' => '',
                    'client_secret' => '',
                    'webhook_id' => '',
                ],
                'sort_order' => 4,
            ]
        );
    }
}
