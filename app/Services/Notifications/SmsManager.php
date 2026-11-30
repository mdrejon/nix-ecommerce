<?php

namespace App\Services\Notifications;

use App\Contracts\SmsDriver;
use App\Enums\DeliveryStatus;
use App\Models\NotificationLog;
use App\Services\Notifications\Sms\Fast2SmsDriver;
use App\Services\Notifications\Sms\LogSmsDriver;
use App\Services\Notifications\Sms\MimSmsDriver;
use App\Services\Notifications\Sms\MsegatSmsDriver;
use App\Services\Notifications\Sms\NexmoSmsDriver;
use App\Services\Notifications\Sms\SparrowSmsDriver;
use App\Services\Notifications\Sms\SslWirelessSmsDriver;
use App\Services\Notifications\Sms\TwilioSmsDriver;
use App\Services\Notifications\Sms\ZenderSmsDriver;
use App\Support\Settings\SettingsRepository;
use InvalidArgumentException;

class SmsManager
{
    /**
     * @var array<string, SmsDriver>
     */
    protected array $drivers = [];

    public function __construct(protected SettingsRepository $settings)
    {
        foreach ([
            new LogSmsDriver,
            new TwilioSmsDriver,
            new NexmoSmsDriver,
            new MsegatSmsDriver,
            new SslWirelessSmsDriver,
            new MimSmsDriver,
            new Fast2SmsDriver,
            new SparrowSmsDriver,
            new ZenderSmsDriver,
        ] as $driver) {
            $this->drivers[$driver->key()] = $driver;
        }
    }

    /**
     * @return array<string, SmsDriver>
     */
    public function allDrivers(): array
    {
        return $this->drivers;
    }

    public function driver(?string $key = null): SmsDriver
    {
        $key ??= $this->defaultDriverKey();

        if (! isset($this->drivers[$key])) {
            throw new InvalidArgumentException("Unsupported SMS driver [{$key}].");
        }

        return $this->drivers[$key];
    }

    public function defaultDriverKey(): string
    {
        return (string) $this->settings->get('sms.default_driver', 'log');
    }

    /**
     * @return array<string, mixed>
     */
    public function credentialsFor(string $driverKey): array
    {
        $creds = $this->settings->get("sms.{$driverKey}", []);

        return is_array($creds) ? $creds : [];
    }

    public function send(string $phone, string $message, ?string $driverKey = null): bool
    {
        $key = $driverKey ?: $this->defaultDriverKey();
        $driver = $this->driver($key);

        return $driver->send($phone, $message, $this->credentialsFor($key));
    }

    public function sendTest(string $phone, string $message, ?string $driverKey = null): bool
    {
        $sent = $this->send($phone, $message, $driverKey);

        NotificationLog::query()->create([
            'channel' => 'sms',
            'recipient' => $phone,
            'event' => 'test_sms',
            'subject' => 'Test SMS ('.($driverKey ?: $this->defaultDriverKey()).')',
            'status' => $sent ? DeliveryStatus::Sent : DeliveryStatus::Failed,
            'error' => $sent ? null : __('SMS driver failed to send test message.'),
            'created_at' => now(),
        ]);

        return $sent;
    }
}
