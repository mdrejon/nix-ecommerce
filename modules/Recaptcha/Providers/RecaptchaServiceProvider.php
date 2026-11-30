<?php

namespace Modules\Recaptcha\Providers;

use App\Support\Menu\MenuRegistry;
use App\Support\Modules\BaseModuleServiceProvider;
use Illuminate\Routing\Router;
use Modules\Recaptcha\Http\Middleware\VerifyRecaptchaToken;
use Modules\Recaptcha\Services\RecaptchaVerifier;

class RecaptchaServiceProvider extends BaseModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RecaptchaVerifier::class);
    }

    public function boot(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->pushMiddlewareToGroup('web', VerifyRecaptchaToken::class);
        $router->aliasMiddleware('recaptcha', VerifyRecaptchaToken::class);

        parent::boot();
    }

    /**
     * @return array<int, string>
     */
    public function permissions(): array
    {
        return [
            'recaptcha.manage',
        ];
    }

    public function menu(MenuRegistry $menu): void
    {
        $menu->add('admin', [
            'key' => 'settings_recaptcha',
            'label' => 'Google reCAPTCHA',
            'icon' => 'fas fa-shield-alt',
            'route' => 'admin.settings.recaptcha.index',
            'active' => 'admin.settings.recaptcha.*',
            'permission' => 'recaptcha.manage',
            'parent' => 'settings',
            'order' => 96,
        ]);
    }
}
