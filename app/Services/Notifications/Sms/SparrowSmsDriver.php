<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;

class SparrowSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'sparrow';
    }

    public function name(): string
    {
        return 'Sparrow SMS';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'token', 'label' => 'Token', 'type' => 'password', 'required' => true],
            ['key' => 'from', 'label' => 'Identity (From)', 'type' => 'text', 'required' => true],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $token = trim((string) ($credentials['token'] ?? ''));
        $from = trim((string) ($credentials['from'] ?? ''));

        if ($token === '' || $from === '') {
            return false;
        }

        $res = Http::asForm()->post('https://api.sparrowsms.com/v2/sms/', [
            'token' => $token,
            'from' => $from,
            'to' => ltrim($phone, '+'),
            'text' => $message,
        ]);

        return $res->successful() && (int) ($res->json('response_code') ?? 200) === 200;
    }
}
