<?php

namespace App\Support\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToVendor
{
    public function vendor(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\Vendor', 'vendor_id');
    }

    public function scopeForVendor(Builder $query, ?int $vendorId): Builder
    {
        if ($vendorId === null) {
            return $query->whereNull($this->qualifyColumn('vendor_id'));
        }

        return $query->where($this->qualifyColumn('vendor_id'), $vendorId);
    }
}
