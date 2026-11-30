<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\SmsDriver;
use Illuminate\Support\Facades\Log;

class LogSmsDriver implements SmsDriver
{
    public function key(): string
    {
        return 'log';
    }

    public function name(): string
    {
        return 'Log (Local Development)';
    }

    public function credentialFields(): array
    {
        return [];
    }

    public function send(string $phone, string $message, array $credentials = []): bool
    {
        Log::info("SMS [log] to {$phone}: {$message}");

        return true;
    }
}
