<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Http;

class TwilioSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'twilio';
    }

    public function name(): string
    {
        return 'Twilio';
    }

    public function credentialFields(): array
    {
        return [
            ['key' => 'account_sid', 'label' => 'Account SID', 'type' => 'text', 'required' => true],
            ['key' => 'auth_token', 'label' => 'Auth Token', 'type' => 'password', 'required' => true],
            ['key' => 'twilio_number', 'label' => 'From Number', 'type' => 'text', 'required' => true],
        ];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        $sid = trim((string) ($credentials['account_sid'] ?? ''));
        $token = trim((string) ($credentials['auth_token'] ?? ''));
        $from = trim((string) ($credentials['twilio_number'] ?? ''));

        if ($sid === '' || $token === '' || $from === '') {
            return false;
        }

        $res = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from,
                'To' => $phone,
                'Body' => $message,
            ]);

        return $res->successful();
    }
}
