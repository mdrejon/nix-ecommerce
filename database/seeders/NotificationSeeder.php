<?php

namespace Database\Seeders;

use App\Enums\NotificationAudience;
use App\Models\EmailTemplate;
use App\Models\NotificationSetting;
use App\Models\SmsTemplate;
use App\Services\Notifications\NotificationEventCatalog;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (NotificationEventCatalog::events() as $slug => $definition) {
            EmailTemplate::query()->firstOrCreate(
                ['slug' => $slug, 'language_code' => 'en'],
                [
                    'name' => $definition['name'],
                    'subject' => $definition['email_subject'],
                    'body' => $definition['email_body'],
                    'variables' => $definition['variables'],
                    'is_active' => true,
                ],
            );

            SmsTemplate::query()->firstOrCreate(
                ['slug' => $slug, 'language_code' => 'en'],
                [
                    'name' => $definition['name'],
                    'body' => $definition['sms_body'],
                    'variables' => $definition['variables'],
                    'is_active' => true,
                ],
            );

            foreach ($definition['audiences'] as $audienceValue) {
                $audience = NotificationAudience::from($audienceValue);

                NotificationSetting::query()->firstOrCreate(
                    ['event' => $slug, 'audience' => $audience->value],
                    [
                        'channels' => $definition['channels'],
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
