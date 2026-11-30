<?php

namespace Modules\MediaManager\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use SoftDeletes;

    protected $table = 'media';

    protected $fillable = [
        'user_id',
        'vendor_id',
        'disk',
        'directory',
        'filename',
        'original_name',
        'mime_type',
        'extension',
        'size',
        'width',
        'height',
        'alt',
        'conversions',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'conversions' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\Vendor', 'vendor_id');
    }

    public function relativePath(?string $filename = null): string
    {
        $dir = trim($this->directory, '/');
        $file = $filename ?? $this->filename;

        return $dir !== '' ? "{$dir}/{$file}" : $file;
    }

    protected function url(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->disk === 'local') {
                return '';
            }

            return Storage::disk($this->disk)->url($this->relativePath());
        });
    }

    protected function thumbUrl(): Attribute
    {
        return Attribute::get(function (): string {
            $thumb = $this->conversions['thumb'] ?? null;

            if ($thumb && $this->disk !== 'local') {
                return Storage::disk($this->disk)->url($this->relativePath($thumb));
            }

            return $this->url;
        });
    }

    protected function mediumUrl(): Attribute
    {
        return Attribute::get(function (): string {
            $medium = $this->conversions['medium'] ?? null;

            if ($medium && $this->disk !== 'local') {
                return Storage::disk($this->disk)->url($this->relativePath($medium));
            }

            return $this->url;
        });
    }

    /**
     * Foreign-key references that point to media.id across core and module tables.
     *
     * @return array<string, array<int, string>>
     */
    public static function referenceColumns(): array
    {
        return [
            'users' => ['avatar_id'],
            'vendors' => ['logo_id', 'cover_id'],
            'categories' => ['icon_id', 'image_id', 'banner_id'],
            'brands' => ['logo_id'],
            'attribute_values' => ['image_id'],
            'products' => ['thumbnail_id', 'meta_image_id'],
            'product_variations' => ['image_id'],
            'product_downloads' => ['media_id'],
            'shipping_providers' => ['logo_id'],
            'payment_gateways' => ['logo_id'],
            'pages' => ['meta_image_id'],
            'slides' => ['image_id', 'mobile_image_id'],
            'popups' => ['image_id', 'logo_id'],
            'blog_posts' => ['image_id'],
        ];
    }

    public function isAttached(): bool
    {
        if (DB::table('mediables')->where('media_id', $this->id)->exists()) {
            return true;
        }

        foreach (self::referenceColumns() as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $this->id)->exists()) {
                    return true;
                }
            }
        }

        return false;
    }
}
