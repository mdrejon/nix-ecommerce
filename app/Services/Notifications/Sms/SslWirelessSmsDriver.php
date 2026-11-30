<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SslWirelessSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'sslwireless';
    }

    public function name(): string
    {
        return 'SSL Wireless';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'api_token', 'label' => 'API Token', 'type' => 'password', 'required' => true],
            ['key' => 'sid', 'label' => 'SID (Stakeholder ID)', 'type' => 'text', 'required' => true],
            ['key' => 'domain', 'label' => 'API Base URL', 'type' => 'text', 'required' => false],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $token = trim((string) ($credentials['api_token'] ?? ''));
        $sid = trim((string) ($credentials['sid'] ?? ''));
        $base = rtrim((string) ($credentials['domain'] ?? 'https://smsplus.sslwireless.com'), '/');

        if ($token === '' || $sid === '') {
            return false;
        }

        $res = Http::acceptJson()->post($base.'/api/v3/send-sms', [
            'api_token' => $token,
            'sid' => $sid,
            'msisdn' => $phone,
            'sms' => $message,
            'csms_id' => Str::random(16),
        ]);

        return $res->successful() && strtoupper((string) ($res->json('status') ?? '')) === 'SUCCESS';
    }
}
