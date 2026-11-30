<?php

namespace App\Support\Settings;

use Illuminate\Support\Facades\Schema;
use Throwable;

class MailConfigLoader
{
    public function __construct(protected SettingsRepository $settings) {}

    /**
     * Apply stored email settings to Laravel's runtime mail configuration.
     */
    public function apply(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        $email = $this->settings->group('email');

        if ($email === []) {
            return;
        }

        $protocol = (string) ($email['protocol'] ?? config('mail.default', 'log'));

        config([
            'mail.default' => $protocol,
            'mail.mailers.smtp.host' => $email['smtp_host'] ?? config('mail.mailers.smtp.host'),
            'mail.mailers.smtp.port' => isset($email['smtp_port']) ? (int) $email['smtp_port'] : config('mail.mailers.smtp.port'),
            'mail.mailers.smtp.username' => $email['smtp_username'] ?? config('mail.mailers.smtp.username'),
            'mail.mailers.smtp.password' => $email['smtp_password'] ?? config('mail.mailers.smtp.password'),
            'mail.mailers.smtp.scheme' => ($email['encryption'] ?? null) === 'ssl' ? 'smtps' : (($email['encryption'] ?? null) === 'tls' ? 'smtp' : null),
            'mail.from.address' => $email['from_address'] ?? config('mail.from.address'),
            'mail.from.name' => $email['from_name'] ?? config('mail.from.name'),
        ]);
    }
}
