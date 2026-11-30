<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;

class Fast2SmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'fast2sms';
    }

    public function name(): string
    {
        return 'Fast2SMS';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'api_key', 'label' => 'Authorization API Key', 'type' => 'password', 'required' => true],
            ['key' => 'sender_id', 'label' => 'Sender ID', 'type' => 'text', 'required' => false],
            ['key' => 'route', 'label' => 'Route', 'type' => 'text', 'required' => false],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        if ($apiKey === '') {
            return false;
        }

        $res = Http::withHeaders(['authorization' => $apiKey])
            ->acceptJson()
            ->post('https://www.fast2sms.com/dev/bulkV2', [
                'route' => $credentials['route'] ?? 'q',
                'sender_id' => $credentials['sender_id'] ?? 'FSTSMS',
                'message' => $message,
                'numbers' => ltrim($phone, '+'),
            ]);

        return $res->successful() && (bool) ($res->json('return') ?? true);
    }
}
