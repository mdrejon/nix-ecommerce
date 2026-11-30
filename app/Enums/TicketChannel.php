<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TicketChannel: string
{
    use HasOptions;

    case Ticket = 'ticket';
    case Chat = 'chat';

    public function label(): string
    {
        return match ($this) {
            self::Ticket => __('Support Ticket'),
            self::Chat => __('Live Chat'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Ticket => 'primary',
            self::Chat => 'info',
        };
    }
}
