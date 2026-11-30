<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;

class MsegatSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'msegat';
    }

    public function name(): string
    {
        return 'Msegat';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'user_name', 'label' => 'Username', 'type' => 'text', 'required' => true],
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'password', 'required' => true],
            ['key' => 'user_sender', 'label' => 'Sender Name', 'type' => 'text', 'required' => true],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $username = trim((string) ($credentials['user_name'] ?? ''));
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $sender = trim((string) ($credentials['user_sender'] ?? ''));

        if ($username === '' || $apiKey === '' || $sender === '') {
            return false;
        }

        $res = Http::acceptJson()->post('https://www.msegat.com/gw/sendsms.php', [
            'userName' => $username,
            'apiKey' => $apiKey,
            'userSender' => $sender,
            'numbers' => ltrim($phone, '+'),
            'msg' => $message,
        ]);

        if (! $res->successful()) {
            return false;
        }

        $code = (string) ($res->json('code') ?? '');

        return in_array($code, ['1', 'M0000'], true);
    }
}
