<?php

namespace App\Services\Notifications;

use App\Enums\NotificationAudience;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Notifications\TemplatedNotification;
use Illuminate\Support\Collection;

class NotificationDispatcher
{
    /**
     * Dispatch a templated notification to recipients when enabled in notification_settings.
     *
     * @param  array<string, mixed>  $data
     */
    public function dispatch(
        string $event,
        NotificationAudience $audience,
        User|Collection|array|null $recipients,
        array $data = [],
        string $languageCode = 'en',
    ): void {
        if ($recipients === null) {
            return;
        }

        $setting = NotificationSetting::query()
            ->where('event', $event)
            ->where('audience', $audience->value)
            ->first();

        if ($setting === null || ! $setting->is_active || empty($setting->channels)) {
            return;
        }

        $channels = array_values(array_filter($setting->channels, 'is_string'));
        if ($channels === []) {
            return;
        }

        $targets = $recipients instanceof Collection
            ? $recipients
            : collect(is_array($recipients) ? $recipients : [$recipients]);

        foreach ($targets->filter()->unique('id') as $recipient) {
            $recipient->notify(new TemplatedNotification($event, $channels, $data, $languageCode));
        }
    }

    /**
     * Return active admin & super-admin users for admin notifications.
     *
     * @return Collection<int, User>
     */
    public function adminRecipients(): Collection
    {
        return User::query()
            ->role(['super-admin', 'admin'])
            ->get();
    }
}
