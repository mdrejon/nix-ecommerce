<?php

namespace Modules\Pos\Providers;

use App\Models\Order;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Pos\Models\PosSession;
use Modules\Pos\Services\PosService;

class PosServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PosService::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'pos_session' => PosSession::class,
        ]);

        Order::resolveRelationUsing('posSession', fn (Order $order): BelongsTo => $order->belongsTo(PosSession::class, 'pos_session_id'));

        $root = $this->modulePath();
        if (is_dir($views = $root.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views')) {
            $this->loadViewsFrom($views, 'pos');
        }

        parent::boot();
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'pos.access',
            'vendor.pos.access',
        ];
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'pos',
            'label' => 'POS',
            'icon' => 'fas fa-cash-register',
            'route' => 'admin.pos.index',
            'active' => 'admin.pos.*',
            'permission' => 'pos.access',
            'order' => 42,
        ]);

        $menu->add('vendor', [
            'key' => 'pos',
            'label' => 'POS',
            'icon' => 'fas fa-cash-register',
            'route' => 'vendor.pos.index',
            'active' => 'vendor.pos.*',
            'permission' => 'vendor.pos.access',
            'order' => 42,
        ]);
    }
}
