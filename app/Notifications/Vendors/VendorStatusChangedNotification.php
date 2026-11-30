<?php

namespace App\Notifications\Vendors;

use App\Models\Vendor;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VendorStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Vendor $vendor,
        public string $status,
        public ?string $reason = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("Shop status updated: {$this->vendor->name}")
            ->line("Your shop '{$this->vendor->name}' status is now: {$this->status}.");

        if ($this->reason !== null && $this->reason !== '') {
            $mail->line("Note: {$this->reason}");
        }

        return $mail;
    }
}
