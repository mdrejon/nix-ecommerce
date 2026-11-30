<?php

namespace Database\Seeders;

use App\Enums\OrderStatusType;
use App\Models\OrderStatus;
use Illuminate\Database\Seeder;

class OrderStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['name' => 'Pending Payment', 'slug' => 'pending', 'type' => OrderStatusType::Pending, 'color' => 'warning', 'sort_order' => 1, 'is_default' => true, 'is_final' => false, 'notify_customer' => true, 'customer_can_cancel' => true, 'is_system' => true],
            ['name' => 'Processing', 'slug' => 'processing', 'type' => OrderStatusType::Processing, 'color' => 'info', 'sort_order' => 2, 'is_default' => false, 'is_final' => false, 'notify_customer' => true, 'customer_can_cancel' => true, 'is_system' => true],
            ['name' => 'On Hold', 'slug' => 'on-hold', 'type' => OrderStatusType::OnHold, 'color' => 'secondary', 'sort_order' => 3, 'is_default' => false, 'is_final' => false, 'notify_customer' => true, 'customer_can_cancel' => true, 'is_system' => true],
            ['name' => 'Shipped', 'slug' => 'shipped', 'type' => OrderStatusType::Shipped, 'color' => 'primary', 'sort_order' => 4, 'is_default' => false, 'is_final' => false, 'notify_customer' => true, 'customer_can_cancel' => false, 'is_system' => true],
            ['name' => 'Delivered', 'slug' => 'delivered', 'type' => OrderStatusType::Delivered, 'color' => 'success', 'sort_order' => 5, 'is_default' => false, 'is_final' => false, 'notify_customer' => true, 'customer_can_cancel' => false, 'is_system' => true],
            ['name' => 'Completed', 'slug' => 'completed', 'type' => OrderStatusType::Completed, 'color' => 'success', 'sort_order' => 6, 'is_default' => false, 'is_final' => true, 'notify_customer' => true, 'customer_can_cancel' => false, 'is_system' => true],
            ['name' => 'Cancelled', 'slug' => 'cancelled', 'type' => OrderStatusType::Cancelled, 'color' => 'danger', 'sort_order' => 7, 'is_default' => false, 'is_final' => true, 'notify_customer' => true, 'customer_can_cancel' => false, 'is_system' => true],
            ['name' => 'Refunded', 'slug' => 'refunded', 'type' => OrderStatusType::Refunded, 'color' => 'dark', 'sort_order' => 8, 'is_default' => false, 'is_final' => true, 'notify_customer' => true, 'customer_can_cancel' => false, 'is_system' => true],
            ['name' => 'Failed', 'slug' => 'failed', 'type' => OrderStatusType::Failed, 'color' => 'danger', 'sort_order' => 9, 'is_default' => false, 'is_final' => true, 'notify_customer' => true, 'customer_can_cancel' => false, 'is_system' => true],
        ];

        foreach ($statuses as $row) {
            OrderStatus::query()->updateOrCreate(['slug' => $row['slug']], $row);
        }
    }
}
