<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\MediaManager\Models\Media;

class ProductDownload extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'variation_id',
        'name',
        'media_id',
        'external_url',
        'download_limit',
        'expiry_days',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'download_limit' => 'integer',
            'expiry_days' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'variation_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }
}
