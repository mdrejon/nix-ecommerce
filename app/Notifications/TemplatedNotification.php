<?php

namespace App\Notifications;

use App\Models\EmailTemplate;
use App\Models\SmsTemplate;
use App\Notifications\Channels\SmsChannel;
use App\Services\Notifications\NotificationEventCatalog;
use App\Services\Notifications\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TemplatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $channels
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $event,
        public array $channels,
        public array $data = [],
        public string $languageCode = 'en',
    ) {}

    /**
     * @return list<string|class-string>
     */
    public function via(object $notifiable): array
    {
        $resolved = [];

        foreach ($this->channels as $channel) {
            if ($channel === 'mail' && trim((string) ($notifiable->email ?? '')) !== '') {
                $resolved[] = 'mail';
            } elseif ($channel === 'sms' && trim((string) ($notifiable->phone ?? '')) !== '') {
                $resolved[] = SmsChannel::class;
            } elseif ($channel === 'database') {
                $resolved[] = 'database';
            }
        }

        return array_values(array_unique($resolved));
    }

    public function renderedSubject(): string
    {
        $template = EmailTemplate::resolveForEvent($this->event, $this->languageCode);
        $fallback = NotificationEventCatalog::events()[$this->event] ?? null;
        $rawSubject = $template?->subject ?? $fallback['email_subject'] ?? $this->event;

        return app(TemplateRenderer::class)->render(
            $rawSubject,
            $this->templateData(),
            NotificationEventCatalog::allowedVariablesFor($this->event),
            escapeHtml: false,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $template = EmailTemplate::resolveForEvent($this->event, $this->languageCode);
        $fallback = NotificationEventCatalog::events()[$this->event] ?? null;
        $renderer = app(TemplateRenderer::class);
        $allowed = NotificationEventCatalog::allowedVariablesFor($this->event);
        $data = $this->templateData();

        $subject = $this->renderedSubject();
        $rawBody = $template?->body ?? $fallback['email_body'] ?? '';
        $bodyHtml = $renderer->render($rawBody, $data, $allowed, escapeHtml: true);

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.templated', [
                'subject' => $subject,
                'bodyHtml' => $bodyHtml,
            ]);
    }

    /**
     * @return array{to: string, message: string}
     */
    public function toSms(object $notifiable): array
    {
        $template = SmsTemplate::resolveForEvent($this->event, $this->languageCode);
        $fallback = NotificationEventCatalog::events()[$this->event] ?? null;
        $rawBody = $template?->body ?? $fallback['sms_body'] ?? '';

        $body = app(TemplateRenderer::class)->render(
            $rawBody,
            $this->templateData(),
            NotificationEventCatalog::allowedVariablesFor($this->event),
            escapeHtml: false,
        );

        return [
            'to' => (string) ($notifiable->phone ?? ''),
            'message' => $body,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title' => $this->renderedSubject(),
            'data' => $this->templateData(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function templateData(): array
    {
        return array_merge([
            'app_name' => (string) setting('general.site_name', config('app.name', 'NIX eCommerce')),
        ], $this->data);
    }
}
