<?php

namespace Modules\Refund\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Refund\Models\Refund;
use Modules\Refund\Models\RefundMessage;

class RefundServiceProvider extends BaseModuleServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap([
            'refund' => Refund::class,
            'refund_message' => RefundMessage::class,
        ]);

        parent::boot();
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'orders.refunds',
            'parent' => 'orders',
            'label' => 'Refund Requests',
            'route' => 'admin.refunds.index',
            'active' => 'admin.refunds.*',
            'permission' => 'orders.view',
            'order' => 25,
        ]);

        $menu->add('vendor', [
            'key' => 'refunds',
            'label' => 'Refunds',
            'icon' => 'fas fa-undo',
            'route' => 'vendor.refunds.index',
            'active' => 'vendor.refunds.*',
            'permission' => 'vendor.orders.view',
            'order' => 35,
        ]);
    }
}
