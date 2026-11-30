<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;

class MimSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'mim-sms';
    }

    public function name(): string
    {
        return 'MiM SMS';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'user_name', 'label' => 'Username', 'type' => 'text', 'required' => true],
            ['key' => 'api_key', 'label' => 'API Key', 'type' => 'password', 'required' => true],
            ['key' => 'sender_name', 'label' => 'Sender Name', 'type' => 'text', 'required' => true],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $user = trim((string) ($credentials['user_name'] ?? ''));
        $apiKey = trim((string) ($credentials['api_key'] ?? ''));
        $sender = trim((string) ($credentials['sender_name'] ?? ''));

        if ($user === '' || $apiKey === '' || $sender === '') {
            return false;
        }

        $res = Http::acceptJson()->post('https://api.mimsms.com/api/SmsSending/SMS', [
            'UserName' => $user,
            'Apikey' => $apiKey,
            'MobileNumber' => $phone,
            'SenderName' => $sender,
            'TransactionType' => 'T',
            'Message' => $message,
        ]);

        return $res->successful() && (string) ($res->json('statusCode') ?? '200') === '200';
    }
}
