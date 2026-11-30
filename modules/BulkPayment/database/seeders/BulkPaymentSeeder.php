<?php

namespace Modules\BulkPayment\Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;
use Modules\BulkPayment\Services\BankTransferGateway;

class BulkPaymentSeeder extends Seeder
{
    public function run(): void
    {
        PaymentGateway::query()->firstOrCreate(
            ['code' => BankTransferGateway::CODE],
            [
                'name' => 'Bank / Mobile Banking Transfer',
                'module' => 'BulkPayment',
                'is_active' => true,
                'is_sandbox' => false,
                'credentials' => [
                    'bank_accounts' => "City Bank A/C: 1234567890\nbKash Merchant: 01700000000\nNagad Merchant: 01800000000",
                    'require_reference' => true,
                ],
                'instructions' => 'Transfer total to Bank/bKash/Nagad account and upload your transaction reference and receipt.',
                'sort_order' => 2,
            ]
        );
    }
}
