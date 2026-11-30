<?php

namespace Modules\Refund\Models;

use App\Models\User;
use App\Support\Media\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundMessage extends Model
{
    use HasMedia;

    protected $fillable = [
        'refund_id',
        'user_id',
        'message',
    ];

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
