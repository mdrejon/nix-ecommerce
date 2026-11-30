<?php

namespace Modules\Blog\Models;

use App\Enums\PostStatus;
use App\Models\User;
use App\Support\Traits\HasSlug;
use App\Support\Translations\HasContentTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\MediaManager\Models\Media;

class BlogPost extends Model
{
    use HasContentTranslations;
    use HasSlug;
    use SoftDeletes;

    public string $slugSource = 'title';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blog_category_id',
        'author_id',
        'title',
        'slug',
        'summary',
        'content',
        'image_id',
        'status',
        'published_at',
        'is_featured',
        'views',
        'meta_title',
        'meta_description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'views' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', PostStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
