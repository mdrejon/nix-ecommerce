<?php

namespace Modules\MenuBuilder\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\MenuBuilder\Database\Seeders\MenuSeeder;
use Modules\MenuBuilder\Models\MenuItem;
use Modules\MenuBuilder\Services\MenuCache;

class MenuBuilderServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MenuCache::class);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'menu_item' => MenuItem::class,
        ]);
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'menus',
            'label' => 'Menus',
            'icon' => 'fas fa-bars',
            'route' => 'admin.menus.index',
            'active' => 'admin.menus.*',
            'permission' => 'cms.view',
            'order' => 115,
        ]);
    }

    /**
     * @return array<int, class-string>
     */
    public function seeders(): array
    {
        return [
            MenuSeeder::class,
        ];
    }
}
