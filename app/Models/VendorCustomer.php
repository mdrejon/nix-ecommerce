<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorCustomer extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'user_id',
        'created_by_vendor',
        'first_order_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_by_vendor' => 'boolean',
            'first_order_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Attach a customer to a vendor automatically when an order is placed.
     */
    public static function attachOnOrder(int $vendorId, int $userId): self
    {
        $record = self::query()->firstOrCreate(
            ['vendor_id' => $vendorId, 'user_id' => $userId],
            ['created_by_vendor' => false, 'first_order_at' => now()],
        );

        if ($record->first_order_at === null) {
            $record->forceFill(['first_order_at' => now()])->save();
        }

        return $record;
    }
}
