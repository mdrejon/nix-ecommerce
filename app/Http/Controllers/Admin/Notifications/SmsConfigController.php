<?php

namespace App\Http\Controllers\Admin\Notifications;

use App\Http\Controllers\Controller;
use App\Services\Notifications\SmsManager;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SmsConfigController extends Controller
{
    public function __construct(
        protected SmsManager $sms,
        protected SettingsRepository $settings,
    ) {}

    public function edit(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $drivers = [];
        foreach ($this->sms->allDrivers() as $key => $driver) {
            $creds = $this->sms->credentialsFor($key);
            $masked = [];

            foreach ($driver->credentialFields() as $field) {
                $fieldKey = (string) ($field['key'] ?? '');
                if ($fieldKey === '') {
                    continue;
                }

                $val = $creds[$fieldKey] ?? '';
                $masked[$fieldKey] = ($field['type'] ?? 'text') === 'password' && $val !== ''
                    ? '********'
                    : $val;
            }

            $drivers[] = [
                'key' => $key,
                'name' => $driver->name(),
                'fields' => $driver->credentialFields(),
                'credentials' => $masked,
            ];
        }

        return Inertia::render('Admin/Notifications/Sms/Configs', [
            'default_driver' => $this->sms->defaultDriverKey(),
            'drivers' => $drivers,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validDriverKeys = array_keys($this->sms->allDrivers());
        $validated = $request->validate([
            'default_driver' => ['required', 'string', 'in:'.implode(',', $validDriverKeys)],
            'drivers' => ['nullable', 'array'],
        ]);

        $this->settings->set('sms.default_driver', $validated['default_driver']);

        foreach (($validated['drivers'] ?? []) as $driverKey => $submittedCreds) {
            if (! in_array($driverKey, $validDriverKeys, true) || ! is_array($submittedCreds)) {
                continue;
            }

            $driver = $this->sms->driver($driverKey);
            $existing = $this->sms->credentialsFor($driverKey);
            $merged = $existing;

            foreach ($driver->credentialFields() as $field) {
                $fieldKey = (string) ($field['key'] ?? '');
                if ($fieldKey === '' || ! array_key_exists($fieldKey, $submittedCreds)) {
                    continue;
                }

                $incoming = $submittedCreds[$fieldKey];
                if (($field['type'] ?? 'text') === 'password' && ($incoming === '********' || $incoming === null || $incoming === '')) {
                    continue;
                }

                $merged[$fieldKey] = $incoming;
            }

            $this->settings->set("sms.{$driverKey}", $merged, encrypt: true);
        }

        return back()->with('success', __('SMS configuration updated.'));
    }

    public function sendTest(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $validDriverKeys = array_keys($this->sms->allDrivers());
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'message' => ['required', 'string', 'max:500'],
            'driver' => ['nullable', 'string', 'in:'.implode(',', $validDriverKeys)],
        ]);

        $ok = $this->sms->sendTest(
            $validated['phone'],
            $validated['message'],
            $validated['driver'] ?? null,
        );

        if (! $ok) {
            return back()->with('error', __('Test SMS delivery failed. Check your gateway credentials and logs.'));
        }

        return back()->with('success', __('Test SMS sent successfully.'));
    }
}
