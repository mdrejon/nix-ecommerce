<?php

namespace Modules\MediaManager\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Support\Facades\Gate;
use Modules\MediaManager\Models\Media;
use Modules\MediaManager\Policies\MediaPolicy;
use Modules\MediaManager\Services\MediaService;

class MediaManagerServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MediaService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Media::class, MediaPolicy::class);
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'media',
            'label' => 'Media Manager',
            'icon' => 'fas fa-folder-open',
            'route' => 'admin.media.index',
            'active' => 'admin.media.*',
            'permission' => 'media.view',
            'order' => 130,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'media.view',
            'media.create',
            'media.delete',
            'vendor.media.view',
            'vendor.media.create',
        ];
    }
}
