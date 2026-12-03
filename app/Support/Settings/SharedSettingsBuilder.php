<?php

namespace App\Support\Settings;

use App\Models\Currency;
use App\Models\Language;
use App\Support\SchemaState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\MediaManager\Models\Media;

class SharedSettingsBuilder
{
    public function __construct(
        protected SettingsRepository $settings,
    ) {}

    /**
     * Resolve active language code and text direction for the request.
     *
     * @return array{code: string, direction: string}
     */
    public function resolveLocale(Request $request): array
    {
        $languages = $this->activeLanguages();
        $sessionLocale = $request->hasSession() ? $request->session()->get('locale') : null;

        if (is_string($sessionLocale) && isset($languages[$sessionLocale])) {
            return [
                'code' => $sessionLocale,
                'direction' => $languages[$sessionLocale]['direction'],
            ];
        }

        $default = collect($languages)->firstWhere('is_default', true);

        if ($default !== null) {
            return [
                'code' => $default['code'],
                'direction' => $default['direction'],
            ];
        }

        return [
            'code' => (string) ($this->settings->get('general.default_language') ?? config('app.locale', 'en')),
            'direction' => 'ltr',
        ];
    }

    /**
     * Resolve active currency payload for the request.
     *
     * @return array<string, mixed>
     */
    public function resolveCurrency(Request $request): array
    {
        $currencies = $this->activeCurrencies();
        $sessionCode = $request->hasSession() ? $request->session()->get('currency') : null;
        $selected = is_string($sessionCode) ? ($currencies[strtoupper($sessionCode)] ?? null) : null;

        if ($selected === null) {
            $selected = collect($currencies)->firstWhere('is_default', true);
        }

        if ($selected !== null) {
            return $selected;
        }

        return [
            'code' => (string) ($this->settings->get('general.default_currency') ?? 'BDT'),
            'symbol' => '৳',
            'rate' => 1.0,
            'position' => (string) ($this->settings->get('preference.symbol_position') ?? 'before'),
            'decimals' => (int) ($this->settings->get('preference.decimal_digits') ?? 2),
            'thousand' => (string) ($this->settings->get('preference.thousand_separator') ?? ','),
            'decimal' => '.',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function activeCurrencies(): array
    {
        if (! SchemaState::hasTable('currencies')) {
            return [];
        }

        return Cache::memo()->rememberForever('active_currencies', function (): array {
            $thousand = (string) ($this->settings->get('preference.thousand_separator') ?? ',');

            return Currency::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('code')
                ->get()
                ->mapWithKeys(fn (Currency $currency): array => [
                    $currency->code => [
                        'code' => $currency->code,
                        'name' => $currency->name,
                        'symbol' => $currency->display_symbol,
                        'rate' => (float) $currency->exchange_rate,
                        'position' => $currency->symbol_position?->value ?? 'before',
                        'decimals' => (int) $currency->decimal_places,
                        'thousand' => $thousand,
                        'decimal' => '.',
                        'is_default' => (bool) $currency->is_default,
                    ],
                ])
                ->all();
        });
    }

    /**
     * @return array<string, array{code: string, name: string, flag: ?string, direction: string, is_default: bool}>
     */
    public function activeLanguages(): array
    {
        if (! SchemaState::hasTable('languages')) {
            return [];
        }

        return Cache::memo()->rememberForever('active_languages', function (): array {
            return Language::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('code')
                ->get()
                ->mapWithKeys(fn (Language $language): array => [
                    $language->code => [
                        'code' => $language->code,
                        'name' => $language->name,
                        'flag' => $language->flag,
                        'direction' => $language->direction?->value ?? 'ltr',
                        'is_default' => (bool) $language->is_default,
                    ],
                ])
                ->all();
        });
    }

    public function mediaUrl(mixed $mediaId): ?string
    {
        if (! $mediaId || ! SchemaState::hasTable('media')) {
            return null;
        }

        return Media::query()->find((int) $mediaId)?->url;
    }

    /**
     * @return array<string, mixed>
     */
    public function storefrontProps(Request $request): array
    {
        $general = $this->settings->group('general');
        $locale = $this->resolveLocale($request);

        return [
            'site_name' => $general['site_name'] ?? config('app.name', 'NIX eCommerce'),
            'logos' => [
                'light_url' => $this->mediaUrl($general['logo_light_id'] ?? $general['company_logo_id'] ?? null),
                'dark_url' => $this->mediaUrl($general['logo_dark_id'] ?? null),
                'favicon_url' => $this->mediaUrl($general['favicon_id'] ?? null),
            ],
            'contact' => [
                'phone' => $general['phone'] ?? null,
                'email' => $general['company_email'] ?? null,
                'address' => $general['company_street'] ?? null,
            ],
            'social_links' => $general['social_links'] ?? [],
            'currency' => $this->resolveCurrency($request),
            'currencies' => array_values($this->activeCurrencies()),
            'languages' => array_values($this->activeLanguages()),
            'locale' => $locale['code'],
            'direction' => $locale['direction'],
            'theme' => $this->settings->group('theme'),
            'recaptcha_site_key' => module_enabled('Recaptcha')
                ? ($this->settings->get('recaptcha.site_key') ?: null)
                : null,
            'modules' => $this->enabledModulesMap(),
            'registration' => [
                'customer' => (bool) config('fortify.registration.customer'),
                'seller' => (bool) config('fortify.registration.seller'),
            ],
            'social_login' => array_values(array_filter(
                SsoConfigLoader::PROVIDERS,
                fn (string $provider): bool => (bool) $this->settings->get("sso.{$provider}_enabled", false),
            )),
            'seo' => [
                'title' => $general['site_name'] ?? config('app.name', 'NIX eCommerce'),
                'description' => $general['tagline'] ?? null,
                'canonical' => $request->url(),
                'organization_json_ld' => [
                    '@context' => 'https://schema.org',
                    '@type' => 'Organization',
                    'name' => $general['site_name'] ?? config('app.name', 'NIX eCommerce'),
                    'url' => url('/'),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function panelProps(Request $request): array
    {
        $general = $this->settings->group('general');
        $preference = $this->settings->group('preference');
        $locale = $this->resolveLocale($request);

        return [
            'site_name' => $general['site_name'] ?? config('app.name', 'NIX eCommerce'),
            'logo_url' => $this->mediaUrl($general['logo_light_id'] ?? $general['company_logo_id'] ?? null),
            'logo_dark_url' => $this->mediaUrl($general['logo_dark_id'] ?? null),
            'favicon_url' => $this->mediaUrl($general['favicon_id'] ?? null),
            'currency' => $this->resolveCurrency($request),
            'languages' => array_values($this->activeLanguages()),
            'date_format' => $preference['date_format'] ?? 'd M Y',
            'locale' => $locale['code'],
            'direction' => $locale['direction'],
            'modules' => $this->enabledModulesMap(),
        ];
    }

    /**
     * @return array<string, bool>
     */
    protected function enabledModulesMap(): array
    {
        return [
            'Blog' => module_enabled('Blog'),
            'Ticket' => module_enabled('Ticket'),
            'Refund' => module_enabled('Refund'),
            'FormBuilder' => module_enabled('FormBuilder'),
            'Inventory' => module_enabled('Inventory'),
            'Delivery' => module_enabled('Delivery'),
            'Pos' => module_enabled('Pos'),
            'Affiliate' => module_enabled('Affiliate'),
            'B2B' => module_enabled('B2B'),
            'Subscription' => module_enabled('Subscription'),
            'Recaptcha' => module_enabled('Recaptcha'),
        ];
    }

    public static function forgetCurrencyAndLanguageCaches(): void
    {
        Cache::memo()->forget('active_currencies');
        Cache::memo()->forget('active_languages');
    }
}
