<?php

namespace App\Support\Settings;

class SsoConfigLoader
{
    /**
     * @var list<string>
     */
    public const PROVIDERS = ['google', 'facebook'];

    public function __construct(protected SettingsRepository $settings) {}

    public function isEnabled(string $provider): bool
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            return false;
        }

        return (bool) $this->settings->get("sso.{$provider}_enabled", false);
    }

    public function apply(?string $provider = null): void
    {
        $targets = $provider !== null ? [$provider] : self::PROVIDERS;
        $sso = $this->settings->group('sso');

        foreach ($targets as $target) {
            if (! in_array($target, self::PROVIDERS, true)) {
                continue;
            }

            config([
                "services.{$target}.client_id" => $sso["{$target}_client_id"] ?? config("services.{$target}.client_id"),
                "services.{$target}.client_secret" => $sso["{$target}_client_secret"] ?? config("services.{$target}.client_secret"),
                "services.{$target}.redirect" => url("/auth/{$target}/callback"),
            ]);
        }
    }
}
