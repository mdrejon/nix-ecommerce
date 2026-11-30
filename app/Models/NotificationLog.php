<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NotificationLog extends Model
{
    public const ?string UPDATED_AT = null;

    protected $fillable = [
        'channel',
        'recipient',
        'event',
        'subject',
        'status',
        'error',
        'notifiable_type',
        'notifiable_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
