<?php

namespace App\Contracts;

interface SmsDriver
{
    public function key(): string;

    public function name(): string;

    /**
     * @return list<array<string, mixed>>
     */
    public function credentialFields(): array;

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function send(string $phone, string $message, array $credentials = []): bool;
}
