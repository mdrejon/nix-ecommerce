<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\SymbolPosition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\ApiSettingsRequest;
use App\Http\Requests\Admin\Settings\EmailSettingsRequest;
use App\Http\Requests\Admin\Settings\GeneralSettingsRequest;
use App\Http\Requests\Admin\Settings\InvoiceSettingsRequest;
use App\Http\Requests\Admin\Settings\MaintenanceSettingsRequest;
use App\Http\Requests\Admin\Settings\OrderSettingsRequest;
use App\Http\Requests\Admin\Settings\PreferenceSettingsRequest;
use App\Http\Requests\Admin\Settings\ProductSettingsRequest;
use App\Http\Requests\Admin\Settings\SendTestEmailRequest;
use App\Http\Requests\Admin\Settings\VerifyEmailSettingsRequest;
use App\Models\Currency;
use App\Models\Language;
use App\Services\Access\ActivityLogger;
use App\Support\Settings\MailConfigLoader;
use App\Support\Settings\SettingsRepository;
use App\Support\Settings\SharedSettingsBuilder;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public const MASK = '********';

    /**
     * Group slug => [Request class, Settings table group, Inertia component, Encrypted keys].
     *
     * @var array<string, array{request: class-string<FormRequest>, db_group: string, component: string, encrypted: list<string>}>
     */
    private const GROUPS = [
        'general' => [
            'request' => GeneralSettingsRequest::class,
            'db_group' => 'general',
            'component' => 'Admin/Settings/General',
            'encrypted' => [],
        ],
        'preference' => [
            'request' => PreferenceSettingsRequest::class,
            'db_group' => 'preference',
            'component' => 'Admin/Settings/Preference',
            'encrypted' => [],
        ],
        'maintenance' => [
            'request' => MaintenanceSettingsRequest::class,
            'db_group' => 'maintenance',
            'component' => 'Admin/Settings/Maintenance',
            'encrypted' => ['secret'],
        ],
        'email' => [
            'request' => EmailSettingsRequest::class,
            'db_group' => 'email',
            'component' => 'Admin/Settings/Email',
            'encrypted' => ['smtp_password'],
        ],
        'verify-email' => [
            'request' => VerifyEmailSettingsRequest::class,
            'db_group' => 'verification',
            'component' => 'Admin/Settings/VerifyEmail',
            'encrypted' => [],
        ],
        'order' => [
            'request' => OrderSettingsRequest::class,
            'db_group' => 'order',
            'component' => 'Admin/Settings/Order',
            'encrypted' => [],
        ],
        'product' => [
            'request' => ProductSettingsRequest::class,
            'db_group' => 'product',
            'component' => 'Admin/Settings/Product',
            'encrypted' => [],
        ],
        'invoice' => [
            'request' => InvoiceSettingsRequest::class,
            'db_group' => 'invoice',
            'component' => 'Admin/Settings/Invoice',
            'encrypted' => [],
        ],
        'api' => [
            'request' => ApiSettingsRequest::class,
            'db_group' => 'api',
            'component' => 'Admin/Settings/Api',
            'encrypted' => [],
        ],
    ];

    public function __construct(
        protected SettingsRepository $settings,
        protected MailConfigLoader $mailConfig,
        protected ActivityLogger $activityLogger,
    ) {}

    public function edit(Request $request, string $group): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $meta = $this->resolveGroup($group);
        $values = $this->settings->group($meta['db_group']);

        foreach ($meta['encrypted'] as $secretKey) {
            if (array_key_exists($secretKey, $values) && (string) $values[$secretKey] !== '') {
                $values[$secretKey] = self::MASK;
            }
        }

        return Inertia::render($meta['component'], [
            'group' => $group,
            'settings' => $values,
            'options' => $this->groupOptions($group),
        ]);
    }

    public function update(Request $request, string $group): RedirectResponse
    {
        $meta = $this->resolveGroup($group);

        /** @var FormRequest $formRequest */
        $formRequest = app($meta['request']);
        $validated = $formRequest->validated();
        $dbGroup = $meta['db_group'];

        foreach ($validated as $key => $value) {
            if (in_array($key, $meta['encrypted'], true)) {
                if ($value === null || $value === '' || $value === self::MASK) {
                    continue;
                }

                $this->settings->set("{$dbGroup}.{$key}", $value, encrypt: true);

                continue;
            }

            $this->settings->set("{$dbGroup}.{$key}", $value);
        }

        $this->afterGroupUpdate($group);

        $this->activityLogger->log('settings.updated', null, [
            'group' => $group,
        ]);

        return back()->with('success', 'Settings updated successfully.');
    }

    public function sendTestEmail(SendTestEmailRequest $request): RedirectResponse
    {
        $this->mailConfig->apply();

        $to = (string) $request->validated('to');
        $subject = (string) ($request->validated('subject') ?: 'NIX eCommerce Test Email');
        $body = (string) ($request->validated('message') ?: 'This is a test email from NIX eCommerce.');

        Mail::raw($body, function (Message $mail) use ($to, $subject): void {
            $mail->to($to)->subject($subject);
        });

        return back()->with('success', "Test email sent to {$to}.");
    }

    /**
     * @return array{request: class-string<FormRequest>, db_group: string, component: string, encrypted: list<string>}
     */
    protected function resolveGroup(string $group): array
    {
        abort_unless(isset(self::GROUPS[$group]), 404);

        return self::GROUPS[$group];
    }

    /**
     * @return array<string, mixed>
     */
    protected function groupOptions(string $group): array
    {
        return match ($group) {
            'general' => [
                'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->get(['code', 'name', 'symbol']),
                'languages' => Language::query()->where('is_active', true)->orderBy('code')->get(['code', 'name']),
                'timezones' => DateTimeZone::listIdentifiers(),
            ],
            'preference' => [
                'symbol_positions' => SymbolPosition::options(),
                'timezones' => DateTimeZone::listIdentifiers(),
            ],
            default => [],
        };
    }

    protected function afterGroupUpdate(string $group): void
    {
        if ($group === 'email') {
            $this->mailConfig->apply();
        }

        if ($group === 'preference') {
            SharedSettingsBuilder::forgetCurrencyAndLanguageCaches();
        }

        if ($group === 'maintenance') {
            $enabled = (bool) $this->settings->get('maintenance.enabled', false);
            if ($enabled) {
                $secret = (string) ($this->settings->get('maintenance.secret') ?? '');
                $args = $secret !== '' ? ['--secret' => $secret] : [];
                Artisan::call('down', $args);
            } elseif (app()->isDownForMaintenance()) {
                Artisan::call('up');
            }
        }
    }
}
