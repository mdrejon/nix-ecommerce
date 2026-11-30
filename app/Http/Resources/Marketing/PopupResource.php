<?php

namespace App\Http\Resources\Marketing;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\MediaManager\Models\Media;

class PopupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $design = is_array($this->design) ? $this->design : [];
        $backgroundMediaId = $design['background_image_id'] ?? null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type?->value ?? (string) $this->type,
            'type_label' => $this->type?->label(),
            'title' => $this->title,
            'content' => $this->content,
            'image_id' => $this->image_id,
            'image_url' => $this->image?->url,
            'logo_id' => $this->logo_id,
            'logo_url' => $this->logo?->url,
            'background_image_url' => is_numeric($backgroundMediaId)
                ? Media::query()->find((int) $backgroundMediaId)?->url
                : null,
            'button_title' => $this->button_title,
            'button_link' => $this->button_link,
            'page_link' => $this->page_link,
            'pages' => $this->pages ?? [],
            'position' => $this->position?->value ?? (string) $this->position,
            'position_label' => $this->position?->label(),
            'width' => $this->width,
            'height' => $this->height,
            'delay_seconds' => $this->delay_seconds,
            'frequency' => $this->frequency?->value ?? (string) $this->frequency,
            'frequency_label' => $this->frequency?->label(),
            'login_enabled' => (bool) $this->login_enabled,
            'design' => $design,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
