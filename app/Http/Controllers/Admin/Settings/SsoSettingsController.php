<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\SsoSettingsRequest;
use App\Support\Settings\SettingsRepository;
use App\Support\Settings\SsoConfigLoader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SsoSettingsController extends Controller
{
    public function __construct(
        protected SettingsRepository $settings,
        protected SsoConfigLoader $ssoConfig,
    ) {}

    public function edit(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $sso = $this->settings->group('sso');

        foreach (SsoConfigLoader::PROVIDERS as $provider) {
            $secretKey = "{$provider}_client_secret";
            if (! empty($sso[$secretKey])) {
                $sso[$secretKey] = SettingsController::MASK;
            }
        }

        return Inertia::render('Admin/Settings/Sso', [
            'settings' => $sso,
            'providers' => SsoConfigLoader::PROVIDERS,
        ]);
    }

    public function update(SsoSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        foreach ($validated as $key => $value) {
            if (str_ends_with($key, '_client_secret')) {
                if ($value === null || $value === '' || $value === SettingsController::MASK) {
                    continue;
                }

                $this->settings->set("sso.{$key}", $value, encrypt: true);

                continue;
            }

            $this->settings->set("sso.{$key}", $value);
        }

        $this->ssoConfig->apply();

        return back()->with('success', 'SSO settings updated.');
    }
}
