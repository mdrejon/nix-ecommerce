<?php

namespace Modules\CMS\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\CMS\Models\Page;

/**
 * @mixin Page
 */
class PageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'type' => $this->type?->value,
            'title' => $this->title,
            'slug' => $this->slug,
            'content' => $this->content,
            'layout' => $this->layout,
            'is_active' => (bool) $this->is_active,
            'is_default_home' => (bool) $this->is_default_home,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'meta_image_id' => $this->meta_image_id,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
