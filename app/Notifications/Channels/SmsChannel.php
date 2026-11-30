<?php

namespace App\Notifications\Channels;

use App\Services\Notifications\SmsManager;
use Illuminate\Notifications\Notification;
use RuntimeException;

class SmsChannel
{
    public function __construct(protected SmsManager $sms) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $payload = $notification->toSms($notifiable);
        if (! is_array($payload)) {
            return;
        }

        $to = trim((string) ($payload['to'] ?? $notifiable->phone ?? ''));
        $message = trim((string) ($payload['message'] ?? ''));

        if ($to === '' || $message === '') {
            return;
        }

        $sent = $this->sms->send($to, $message);
        if (! $sent) {
            throw new RuntimeException(__('SMS gateway failed to deliver message to :phone.', ['phone' => $to]));
        }
    }
}
