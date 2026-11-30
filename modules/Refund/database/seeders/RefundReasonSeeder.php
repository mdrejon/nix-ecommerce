<?php

namespace Modules\Refund\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Refund\Models\RefundReason;

class RefundReasonSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            'Damaged or defective item',
            'Wrong item delivered',
            'Item missing from package',
            'Quality not as expected',
            'Size or fit issue',
            'Changed mind within return window',
        ];

        foreach ($reasons as $index => $name) {
            RefundReason::query()->firstOrCreate(
                ['name' => $name],
                [
                    'is_active' => true,
                    'sort_order' => ($index + 1) * 10,
                ],
            );
        }
    }
}
