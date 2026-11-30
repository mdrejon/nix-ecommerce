<?php

namespace Modules\CMS\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\CMS\Database\Seeders\CmsPageSeeder;
use Modules\CMS\Database\Seeders\SliderSeeder;
use Modules\CMS\Models\Page;
use Modules\CMS\Services\HomePageService;
use Modules\CMS\Services\HomeSectionRegistry;
use Modules\CMS\Services\HtmlSanitizerService;

class CMSServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HtmlSanitizerService::class);
        $this->app->singleton(HomeSectionRegistry::class);
        $this->app->singleton(HomePageService::class);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'page' => Page::class,
        ]);
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'website_setup',
            'label' => 'Website Setup',
            'icon' => 'fas fa-paint-brush',
            'order' => 110,
        ]);

        $menu->add('admin', [
            'key' => 'website_setup.pages',
            'parent' => 'website_setup',
            'label' => 'Pages',
            'route' => 'admin.cms.pages.index',
            'active' => 'admin.cms.pages.*',
            'permission' => 'cms.view',
            'order' => 10,
        ]);

        $menu->add('admin', [
            'key' => 'website_setup.homes',
            'parent' => 'website_setup',
            'label' => 'Home Pages',
            'route' => 'admin.cms.homes.index',
            'active' => 'admin.cms.homes.*',
            'permission' => 'cms.view',
            'order' => 20,
        ]);

        $menu->add('admin', [
            'key' => 'website_setup.sliders',
            'parent' => 'website_setup',
            'label' => 'Sliders',
            'route' => 'admin.cms.sliders.index',
            'active' => 'admin.cms.sliders.*',
            'permission' => 'cms.view',
            'order' => 25,
        ]);

        $menu->add('admin', [
            'key' => 'website_setup.theme',
            'parent' => 'website_setup',
            'label' => 'Theme Options',
            'route' => 'admin.cms.theme.edit',
            'active' => 'admin.cms.theme.*',
            'permission' => 'cms.view',
            'order' => 30,
        ]);

        $menu->add('vendor', [
            'key' => 'decorate_shop',
            'label' => 'Decorate Shop',
            'icon' => 'fas fa-palette',
            'route' => 'vendor.homes.index',
            'active' => 'vendor.homes.*',
            'order' => 155,
        ]);
    }

    /**
     * @return array<int, class-string>
     */
    public function seeders(): array
    {
        return [
            CmsPageSeeder::class,
            SliderSeeder::class,
        ];
    }
}
