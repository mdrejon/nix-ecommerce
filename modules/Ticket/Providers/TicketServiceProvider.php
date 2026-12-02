<?php

namespace Modules\Ticket\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Ticket\Models\Ticket;
use Modules\Ticket\Models\TicketReply;

class TicketServiceProvider extends BaseModuleServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'ticket' => Ticket::class,
            'ticket_reply' => TicketReply::class,
        ]);

        parent::boot();
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'tickets',
            'label' => 'Support Tickets',
            'icon' => 'fas fa-life-ring',
            'order' => 120,
        ]);

        $menu->add('admin', [
            'key' => 'tickets.all',
            'parent' => 'tickets',
            'label' => 'All Tickets',
            'route' => 'admin.tickets.index',
            'active' => 'admin.tickets.index',
            'permission' => 'customers.view',
            'order' => 10,
        ]);

        $menu->add('admin', [
            'key' => 'tickets.create',
            'parent' => 'tickets',
            'label' => 'Add Ticket',
            'route' => 'admin.tickets.create',
            'active' => 'admin.tickets.create',
            'permission' => 'customers.view',
            'order' => 20,
        ]);

        $menu->add('vendor', [
            'key' => 'tickets',
            'label' => 'Tickets',
            'icon' => 'fas fa-life-ring',
            'route' => 'vendor.tickets.index',
            'active' => 'vendor.tickets.*',
            'order' => 148,
        ]);
    }
}
