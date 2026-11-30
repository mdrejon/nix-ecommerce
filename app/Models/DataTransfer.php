<?php

namespace App\Models;

use App\Enums\TransferDirection;
use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataTransfer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'vendor_id',
        'direction',
        'entity',
        'file_path',
        'disk',
        'filters',
        'status',
        'total_rows',
        'processed_rows',
        'failed_rows',
        'errors',
        'finished_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => TransferDirection::class,
            'status' => TransferStatus::class,
            'filters' => 'array',
            'errors' => 'array',
            'total_rows' => 'integer',
            'processed_rows' => 'integer',
            'failed_rows' => 'integer',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
