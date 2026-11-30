<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;

class ZenderSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'zender';
    }

    public function name(): string
    {
        return 'Zender';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'base_url', 'label' => 'Base URL', 'type' => 'text', 'required' => true],
            ['key' => 'secret', 'label' => 'API Secret', 'type' => 'password', 'required' => true],
            ['key' => 'device', 'label' => 'Device Unique ID', 'type' => 'text', 'required' => false],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $baseUrl = rtrim((string) ($credentials['base_url'] ?? ''), '/');
        $secret = trim((string) ($credentials['secret'] ?? ''));

        if ($baseUrl === '' || $secret === '') {
            return false;
        }

        $res = Http::asForm()->post($baseUrl.'/api/send/sms', [
            'secret' => $secret,
            'mode' => 'devices',
            'device' => $credentials['device'] ?? '',
            'phone' => $phone,
            'message' => $message,
        ]);

        return $res->successful() && (int) ($res->json('status') ?? 200) === 200;
    }
}
