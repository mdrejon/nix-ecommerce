<?php

namespace App\Models;

use App\Enums\NotificationAudience;
use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    protected $fillable = [
        'event',
        'audience',
        'channels',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'audience' => NotificationAudience::class,
            'channels' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
