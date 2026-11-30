<?php

namespace Modules\CMS\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\CMS\Models\Slide;
use Modules\CMS\Models\Slider;

/**
 * @mixin Slider
 */
class SliderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'is_active' => (bool) $this->is_active,
            'slides' => $this->whenLoaded('slides', fn (): array => $this->slides->map(
                fn (Slide $slide): array => [
                    'id' => $slide->id,
                    'title' => $slide->title,
                    'sub_title' => $slide->sub_title,
                    'description' => $slide->description,
                    'button_title' => $slide->button_title,
                    'button_link' => $slide->button_link,
                    'open_in_new_window' => (bool) $slide->open_in_new_window,
                    'image_id' => $slide->image_id,
                    'image_url' => $slide->relationLoaded('image') ? $slide->image?->url : null,
                    'mobile_image_id' => $slide->mobile_image_id,
                    'mobile_image_url' => $slide->relationLoaded('mobileImage') ? $slide->mobileImage?->url : null,
                    'design' => $slide->design ?? [],
                    'sort_order' => (int) $slide->sort_order,
                    'is_active' => (bool) $slide->is_active,
                    'starts_at' => $slide->starts_at?->toIso8601String(),
                    'ends_at' => $slide->ends_at?->toIso8601String(),
                ],
            )->values()->all()),
        ];
    }
}
