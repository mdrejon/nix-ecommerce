<?php

namespace Modules\Paytm\Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;
use Modules\Paytm\Services\PaytmGateway;

class PaytmSeeder extends Seeder
{
    public function run(): void
    {
        PaymentGateway::query()->firstOrCreate(
            ['code' => PaytmGateway::CODE],
            [
                'name' => 'Paytm',
                'module' => 'Paytm',
                'is_active' => false,
                'is_sandbox' => true,
                'credentials' => [
                    'merchant_id' => '',
                    'merchant_key' => '',
                    'website' => 'WEBSTAGING',
                    'channel_id' => 'WEB',
                    'industry_type' => 'Retail',
                ],
                'sort_order' => 5,
            ]
        );
    }
}
