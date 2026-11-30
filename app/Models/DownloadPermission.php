<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadPermission extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_item_id',
        'user_id',
        'product_download_id',
        'token',
        'downloads_remaining',
        'download_count',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'downloads_remaining' => 'integer',
            'download_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function productDownload(): BelongsTo
    {
        return $this->belongsTo(ProductDownload::class);
    }
}
