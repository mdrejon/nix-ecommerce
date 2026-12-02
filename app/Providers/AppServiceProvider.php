<?php

namespace App\Providers;

use App\Contracts\PriceResolver;
use App\Contracts\ShippingCalculator;
use App\Contracts\StockKeeper;
use App\Contracts\SubscriptionGuard;
use App\Contracts\TaxCalculator;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Listeners\Finance\CreditVendorPendingEarningOnDelivery;
use App\Listeners\Orders\AttachVendorCustomersOnOrderPlaced;
use App\Listeners\Orders\LogOrderPlacedActivity;
use App\Listeners\Storefront\MergeGuestCartOnLogin;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Models\WithdrawalMethod;
use App\Policies\Access\RolePolicy;
use App\Policies\Access\UserPolicy;
use App\Policies\Catalog\ProductPolicy;
use App\Policies\Marketing\CouponPolicy;
use App\Services\Access\ActivityLogger;
use App\Services\Catalog\CategoryTreeCache;
use App\Services\Catalog\DefaultPriceResolver;
use App\Services\Catalog\DefaultStockKeeper;
use App\Services\Catalog\ProductService;
use App\Services\Dashboard\CoreDashboardWidgets;
use App\Services\Dashboard\DashboardWidgetRegistry;
use App\Services\Localization\TranslationLoader;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Notifications\SmsManager;
use App\Services\Payments\PaymentManager;
use App\Services\Shipping\NullShippingCalculator;
use App\Services\Storefront\CartService;
use App\Services\Tax\NullTaxCalculator;
use App\Services\Vendor\NullSubscriptionGuard;
use App\Support\Menu\AdminMenu;
use App\Support\Menu\MenuRegistry;
use App\Support\Menu\VendorMenu;
use App\Support\SchemaState;
use App\Support\Settings\MailConfigLoader;
use App\Support\Settings\SettingsRepository;
use App\Support\Settings\SharedSettingsBuilder;
use App\Support\Settings\SsoConfigLoader;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\MediaManager\Models\Media;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MenuRegistry::class);
        $this->app->singleton(DashboardWidgetRegistry::class);
        $this->app->singleton(SettingsRepository::class);
        $this->app->singleton(ActivityLogger::class);
        $this->app->singleton(MailConfigLoader::class);
        $this->app->singleton(TranslationLoader::class);
        $this->app->singleton(SharedSettingsBuilder::class);
        $this->app->singleton(SsoConfigLoader::class);
        $this->app->singleton(CategoryTreeCache::class);
        $this->app->singleton(ProductService::class);
        $this->app->singleton(CartService::class);
        $this->app->singleton(PaymentManager::class);
        $this->app->singleton(SmsManager::class);
        $this->app->singleton(NotificationDispatcher::class);
        $this->app->bind(ShippingCalculator::class, NullShippingCalculator::class);
        $this->app->bind(TaxCalculator::class, NullTaxCalculator::class);
        $this->app->bind(StockKeeper::class, DefaultStockKeeper::class);
        $this->app->bind(PriceResolver::class, DefaultPriceResolver::class);
        $this->app->bind(SubscriptionGuard::class, NullSubscriptionGuard::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading($this->app->environment('local'));

        Relation::enforceMorphMap([
            'user' => User::class,
            'media' => Media::class,
            'category' => Category::class,
            'brand' => Brand::class,
            'attribute' => Attribute::class,
            'attribute_value' => AttributeValue::class,
            'product' => Product::class,
            'vendor' => Vendor::class,
            'wallet' => Wallet::class,
            'coupon' => Coupon::class,
            'order' => Order::class,
            'sub_order' => SubOrder::class,
            'withdrawal' => Withdrawal::class,
            'withdrawal_method' => WithdrawalMethod::class,
            'review' => Review::class,
        ]);

        $menu = $this->app->make(MenuRegistry::class);

        AdminMenu::register($menu);
        VendorMenu::register($menu);

        CoreDashboardWidgets::register($this->app->make(DashboardWidgetRegistry::class));

        Gate::before(fn (User $user, string $ability): ?bool => $user->hasRole('super-admin') ? true : null);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Coupon::class, CouponPolicy::class);

        $this->app->make(MailConfigLoader::class)->apply();
        $this->registerAuthActivityListeners();

        Event::listen([MigrationsStarted::class, MigrationsEnded::class], fn () => SchemaState::flush());
        Event::listen(OrderPlaced::class, AttachVendorCustomersOnOrderPlaced::class);
        Event::listen(OrderPlaced::class, LogOrderPlacedActivity::class);
        Event::listen(OrderStatusChanged::class, CreditVendorPendingEarningOnDelivery::class);

        RateLimiter::for('api_v1', function (Request $request): Limit {
            $perMinute = max(1, (int) $this->app->make(SettingsRepository::class)->get('api.rate_limit', 60));
            $key = $request->user()?->getAuthIdentifier()
                ? 'api:user:'.$request->user()->getAuthIdentifier()
                : 'api:ip:'.$request->ip();

            return Limit::perMinute($perMinute)->by($key);
        });
    }

    protected function registerAuthActivityListeners(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            app(MergeGuestCartOnLogin::class)->handle($event);

            app(ActivityLogger::class)->log(
                'login',
                $event->user,
                ['guard' => $event->guard],
                (int) $event->user->getAuthIdentifier(),
            );
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user === null) {
                return;
            }

            app(ActivityLogger::class)->log(
                'logout',
                $event->user,
                ['guard' => $event->guard],
                (int) $event->user->getAuthIdentifier(),
            );
        });

        Event::listen(Failed::class, function (Failed $event): void {
            app(ActivityLogger::class)->log(
                'login_failed',
                $event->user,
                [
                    'guard' => $event->guard,
                    'identifier' => $event->credentials['email'] ?? ($event->credentials['phone'] ?? null),
                ],
                $event->user ? (int) $event->user->getAuthIdentifier() : null,
            );
        });
    }
}
