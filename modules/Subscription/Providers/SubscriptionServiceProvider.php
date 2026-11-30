<?php

namespace Modules\Subscription\Providers;

use App\Contracts\SubscriptionGuard;
use App\Events\Payments\StandalonePaymentSucceeded;
use App\Models\Vendor;
use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Modules\Subscription\Console\ExpireVendorSubscriptionsCommand;
use Modules\Subscription\Listeners\ActivateSubscriptionOnPaymentSucceeded;
use Modules\Subscription\Models\SubscriptionPlan;
use Modules\Subscription\Models\VendorSubscription;
use Modules\Subscription\Services\SubscriptionService;

class SubscriptionServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SubscriptionService::class);
        $this->app->bind(SubscriptionGuard::class, SubscriptionService::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'subscription_plan' => SubscriptionPlan::class,
            'vendor_subscription' => VendorSubscription::class,
        ]);

        Vendor::resolveRelationUsing(
            'subscriptions',
            fn (Vendor $vendor): HasMany => $vendor->hasMany(VendorSubscription::class, 'vendor_id')
        );

        Event::listen(
            StandalonePaymentSucceeded::class,
            ActivateSubscriptionOnPaymentSucceeded::class
        );

        if ($this->app->runningInConsole()) {
            $this->commands([
                ExpireVendorSubscriptionsCommand::class,
            ]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $schedule->command('subscriptions:expire')->dailyAt('01:00');
            });
        }

        parent::boot();
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'subscription.view',
            'subscription.manage',
        ];
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'subscription_plans',
            'label' => 'Subscription plans',
            'icon' => 'fas fa-crown',
            'route' => 'admin.subscriptions.index',
            'active' => 'admin.subscriptions.*',
            'permission' => 'subscription.view',
            'order' => 142,
        ]);

        $menu->add('vendor', [
            'key' => 'vendor_my_plan',
            'label' => 'My plan',
            'icon' => 'fas fa-crown',
            'route' => 'vendor.subscription.index',
            'active' => 'vendor.subscription.*',
            'order' => 75,
        ]);
    }
}
