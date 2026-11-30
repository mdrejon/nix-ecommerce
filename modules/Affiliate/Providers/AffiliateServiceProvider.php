<?php

namespace Modules\Affiliate\Providers;

use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Modules\Affiliate\Http\Middleware\TrackAffiliateReferral;
use Modules\Affiliate\Listeners\ProcessAffiliateCommissionOnOrderStatusChanged;
use Modules\Affiliate\Listeners\RecordAffiliateReferralOnOrderPlaced;
use Modules\Affiliate\Models\Affiliate;
use Modules\Affiliate\Models\AffiliateReferral;
use Modules\Affiliate\Services\AffiliateService;

class AffiliateServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AffiliateService::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'affiliate' => Affiliate::class,
            'affiliate_referral' => AffiliateReferral::class,
        ]);

        $this->app->make(Router::class)->pushMiddlewareToGroup('web', TrackAffiliateReferral::class);

        Event::listen(OrderPlaced::class, RecordAffiliateReferralOnOrderPlaced::class);
        Event::listen(OrderStatusChanged::class, ProcessAffiliateCommissionOnOrderStatusChanged::class);

        parent::boot();
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'affiliate.view',
            'affiliate.manage',
        ];
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'affiliates',
            'label' => 'Affiliates',
            'icon' => 'fas fa-share-alt',
            'order' => 135,
        ]);

        $menu->add('admin', [
            'key' => 'affiliates.list',
            'parent' => 'affiliates',
            'label' => 'Affiliates',
            'route' => 'admin.affiliates.index',
            'active' => 'admin.affiliates.index',
            'permission' => 'affiliate.view',
            'order' => 10,
        ]);

        $menu->add('admin', [
            'key' => 'affiliates.referrals',
            'parent' => 'affiliates',
            'label' => 'Referrals',
            'route' => 'admin.affiliates.referrals.index',
            'active' => 'admin.affiliates.referrals.*',
            'permission' => 'affiliate.view',
            'order' => 20,
        ]);

        $menu->add('admin', [
            'key' => 'affiliates.settings',
            'parent' => 'affiliates',
            'label' => 'Settings',
            'route' => 'admin.affiliates.settings.edit',
            'active' => 'admin.affiliates.settings.*',
            'permission' => 'affiliate.manage',
            'order' => 30,
        ]);
    }
}
