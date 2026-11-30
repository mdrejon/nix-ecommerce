<?php

namespace App\Listeners\Notifications;

use App\Enums\DeliveryStatus;
use App\Models\NotificationLog;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\TemplatedNotification;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;

class LogNotificationOutcome
{
    public function handleSent(NotificationSent $event): void
    {
        $this->record($event->notifiable, $event->notification, $event->channel, DeliveryStatus::Sent);
    }

    public function handleFailed(NotificationFailed $event): void
    {
        $error = $event->data['exception'] ?? null;
        $message = $error instanceof \Throwable ? $error->getMessage() : (is_string($error) ? $error : 'Notification delivery failed.');

        $this->record($event->notifiable, $event->notification, $event->channel, DeliveryStatus::Failed, $message);
    }

    protected function record(
        mixed $notifiable,
        object $notification,
        string $channel,
        DeliveryStatus $status,
        ?string $error = null,
    ): void {
        $normalizedChannel = $channel === SmsChannel::class ? 'sms' : $channel;
        if (! in_array($normalizedChannel, ['mail', 'sms', 'database'], true)) {
            return;
        }

        $recipient = match ($normalizedChannel) {
            'sms' => (string) ($notifiable->phone ?? $notifiable->email ?? 'unknown'),
            'mail' => (string) ($notifiable->email ?? 'unknown'),
            default => (string) ($notifiable->email ?? $notifiable->id ?? 'user'),
        };

        $eventName = $notification instanceof TemplatedNotification
            ? $notification->event
            : class_basename($notification);

        $subject = $notification instanceof TemplatedNotification
            ? $notification->renderedSubject()
            : null;

        NotificationLog::query()->create([
            'channel' => $normalizedChannel,
            'recipient' => mb_substr($recipient, 0, 191),
            'event' => mb_substr($eventName, 0, 60),
            'subject' => $subject !== null ? mb_substr($subject, 0, 255) : null,
            'status' => $status,
            'error' => $error,
            'notifiable_type' => is_object($notifiable) && method_exists($notifiable, 'getMorphClass')
                ? $notifiable->getMorphClass()
                : null,
            'notifiable_id' => is_object($notifiable) && isset($notifiable->id) ? $notifiable->id : null,
            'created_at' => now(),
        ]);
    }
}
