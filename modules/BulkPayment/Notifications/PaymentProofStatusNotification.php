<?php

namespace Modules\BulkPayment\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentProofStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly string $decision,
        public readonly ?string $reason = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(__('Payment proof :decision for order :number', [
                'decision' => $this->decision,
                'number' => $this->order->number,
            ]));

        if ($this->decision === 'approved') {
            $mail->line(__('Your payment proof for order :number has been approved.', ['number' => $this->order->number]));
        } else {
            $mail->line(__('Your payment proof for order :number was rejected.', ['number' => $this->order->number]));
            if ($this->reason) {
                $mail->line(__('Reason: :reason', ['reason' => $this->reason]));
            }
        }

        return $mail;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->number,
            'decision' => $this->decision,
            'reason' => $this->reason,
        ];
    }
}
