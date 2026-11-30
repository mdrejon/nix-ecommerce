<?php

namespace App\Notifications\Catalog;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductApprovalNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Product $product,
        public bool $approved,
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
        $statusWord = $this->approved ? 'approved' : 'rejected';

        $mail = (new MailMessage)
            ->subject("Product {$statusWord}: {$this->product->name}")
            ->line("Your product '{$this->product->name}' has been {$statusWord}.");

        if (! $this->approved && $this->reason !== null && $this->reason !== '') {
            $mail->line("Reason: {$this->reason}");
        }

        return $mail;
    }
}
