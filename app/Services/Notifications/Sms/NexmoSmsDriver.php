<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;

class NexmoSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'nexmo';
    }

    public function name(): string
    {
        return 'Nexmo / Vonage';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'text', 'required' => true],
            ['key' => 'api_secret', 'label' => 'API Secret', 'type' => 'password', 'required' => true],
            ['key' => 'from', 'label' => 'Sender Name / Number', 'type' => 'text', 'required' => true],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $apiSecret = trim((string) ($credentials['api_secret'] ?? ''));
        $from = trim((string) ($credentials['from'] ?? 'NIX'));

        if ($apiKey === '' || $apiSecret === '') {
            return false;
        }

        $res = Http::acceptJson()->post('https://rest.nexmo.com/sms/json', [
            'api_key' => $apiKey,
            'api_secret' => $apiSecret,
            'from' => $from,
            'to' => ltrim($phone, '+'),
            'text' => $message,
        ]);

        if (! $res->successful()) {
            return false;
        }

        $status = (string) ($res->json('messages.0.status') ?? '');

        return $status === '0';
    }
}
