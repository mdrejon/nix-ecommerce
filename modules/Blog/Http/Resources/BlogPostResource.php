<?php

namespace Modules\Blog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BlogPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translated('title'),
            'slug' => $this->slug,
            'summary' => $this->translated('summary'),
            'content' => $this->when(
                $request->routeIs('blog.show', 'admin.blogs.*'),
                fn (): string => (string) $this->translated('content'),
            ),
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'is_featured' => (bool) $this->is_featured,
            'views' => (int) $this->views,
            'published_at' => $this->published_at?->toIso8601String(),
            'image_id' => $this->image_id,
            'image_url' => $this->relationLoaded('image') ? $this->image?->url : null,
            'blog_category_id' => $this->blog_category_id,
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->translated('name'),
                'slug' => $this->category->slug,
            ] : null),
            'author' => $this->whenLoaded('author', fn () => $this->author ? [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ] : null),
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'url' => route('blog.show', $this->slug),
        ];
    }
}
