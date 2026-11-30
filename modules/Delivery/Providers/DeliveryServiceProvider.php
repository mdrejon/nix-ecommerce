<?php

namespace Modules\Delivery\Providers;

use App\Contracts\DeliveryDirectory;
use App\Enums\Panel;
use App\Models\Role;
use App\Models\SubOrder;
use App\Models\User;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Delivery\Models\DeliveryAssignment;
use Modules\Delivery\Models\DeliveryMan;
use Modules\Delivery\Services\DeliveryService;
use Throwable;

class DeliveryServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DeliveryService::class);
        $this->app->bind(DeliveryDirectory::class, DeliveryService::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'delivery_man' => DeliveryMan::class,
            'delivery_assignment' => DeliveryAssignment::class,
        ]);

        SubOrder::resolveRelationUsing('deliveryAssignment', fn (SubOrder $subOrder): HasOne => $subOrder->hasOne(DeliveryAssignment::class));
        User::resolveRelationUsing('deliveryMan', fn (User $user): HasOne => $user->hasOne(DeliveryMan::class));

        $deliveryRoutes = $this->modulePath().DIRECTORY_SEPARATOR.'routes'.DIRECTORY_SEPARATOR.'delivery.php';
        if (is_file($deliveryRoutes)) {
            Route::middleware(['web', 'panel', 'auth', 'panel.access:delivery'])
                ->prefix('delivery')
                ->name('delivery.')
                ->group($deliveryRoutes);
        }

        parent::boot();
    }

    public function onEnable(): void
    {
        try {
            if (Schema::hasTable('roles')) {
                Role::firstOrCreate(
                    ['name' => 'delivery-man', 'guard_name' => 'web'],
                    ['display_name' => 'Delivery Man', 'panel' => Panel::Delivery, 'is_system' => true],
                );
            }
        } catch (Throwable) {
            // DB may be offline during CLI enable.
        }
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'delivery.view',
            'delivery.manage',
            'delivery.settings.manage',
        ];
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'delivery',
            'label' => 'Delivery Boy',
            'icon' => 'fas fa-truck',
            'order' => 85,
        ]);

        $menu->add('admin', [
            'key' => 'delivery.carriers',
            'parent' => 'delivery',
            'label' => 'Delivery Men',
            'route' => 'admin.delivery.carriers.index',
            'active' => 'admin.delivery.carriers.*',
            'permission' => 'delivery.view',
            'order' => 10,
        ]);

        $menu->add('admin', [
            'key' => 'delivery.assignments',
            'parent' => 'delivery',
            'label' => 'Assignments',
            'route' => 'admin.delivery.assignments.index',
            'active' => 'admin.delivery.assignments.*',
            'permission' => 'delivery.view',
            'order' => 20,
        ]);

        $menu->add('admin', [
            'key' => 'delivery.withdrawals',
            'parent' => 'delivery',
            'label' => 'Withdrawals',
            'route' => 'admin.delivery.withdrawals.index',
            'active' => 'admin.delivery.withdrawals.*',
            'permission' => 'delivery.view',
            'order' => 30,
        ]);

        $menu->add('admin', [
            'key' => 'delivery.settings',
            'parent' => 'delivery',
            'label' => 'Settings',
            'route' => 'admin.delivery.settings.edit',
            'active' => 'admin.delivery.settings.*',
            'permission' => 'delivery.settings.manage',
            'order' => 40,
        ]);
    }
}
