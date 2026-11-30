<?php

namespace Modules\Ticket\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Ticket\Models\TicketDepartment;
use Modules\Ticket\Models\TicketPriority;
use Modules\Ticket\Models\TicketStatus;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['General Support', 'Sales', 'Technical', 'Marketing'] as $department) {
            TicketDepartment::query()->firstOrCreate(
                ['name' => $department],
                ['is_active' => true],
            );
        }

        $statuses = [
            ['name' => 'Open', 'color' => 'primary', 'is_closed' => false, 'is_default' => true, 'sort_order' => 10],
            ['name' => 'In Progress', 'color' => 'info', 'is_closed' => false, 'is_default' => false, 'sort_order' => 20],
            ['name' => 'Answered', 'color' => 'success', 'is_closed' => false, 'is_default' => false, 'sort_order' => 30],
            ['name' => 'On Hold', 'color' => 'warning', 'is_closed' => false, 'is_default' => false, 'sort_order' => 40],
            ['name' => 'Complete', 'color' => 'secondary', 'is_closed' => true, 'is_default' => false, 'sort_order' => 50],
        ];

        foreach ($statuses as $status) {
            TicketStatus::query()->firstOrCreate(
                ['name' => $status['name']],
                $status,
            );
        }

        $priorities = [
            ['name' => 'Low', 'color' => 'secondary', 'sort_order' => 10],
            ['name' => 'Medium', 'color' => 'warning', 'sort_order' => 20],
            ['name' => 'High', 'color' => 'danger', 'sort_order' => 30],
        ];

        foreach ($priorities as $priority) {
            TicketPriority::query()->firstOrCreate(
                ['name' => $priority['name']],
                $priority,
            );
        }
    }
}
