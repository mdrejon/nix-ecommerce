<?php

namespace Modules\Coinbase\Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;
use Modules\Coinbase\Services\CoinbaseGateway;

class CoinbaseSeeder extends Seeder
{
    public function run(): void
    {
        PaymentGateway::query()->firstOrCreate(
            ['code' => CoinbaseGateway::CODE],
            [
                'name' => 'Coinbase Commerce',
                'module' => 'Coinbase',
                'is_active' => false,
                'is_sandbox' => true,
                'credentials' => [
                    'api_key' => '',
                    'webhook_secret' => '',
                ],
                'sort_order' => 6,
            ]
        );
    }
}
