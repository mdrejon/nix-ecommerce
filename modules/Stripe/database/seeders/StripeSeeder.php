<?php

namespace Modules\Stripe\Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;
use Modules\Stripe\Services\StripeGateway;

class StripeSeeder extends Seeder
{
    public function run(): void
    {
        PaymentGateway::query()->firstOrCreate(
            ['code' => StripeGateway::CODE],
            [
                'name' => 'Stripe',
                'module' => 'Stripe',
                'is_active' => false,
                'is_sandbox' => true,
                'credentials' => [
                    'publishable_key' => '',
                    'secret_key' => '',
                    'webhook_secret' => '',
                ],
                'sort_order' => 3,
            ]
        );
    }
}
