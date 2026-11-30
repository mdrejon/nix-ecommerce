<?php

namespace Modules\FormBuilder\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FormResource extends JsonResource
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
            'type' => $this->type?->value,
            'type_label' => $this->type?->label(),
            'visibility' => $this->visibility?->value,
            'visibility_label' => $this->visibility?->label(),
            'fields' => $this->fields ?? [],
            'allows_edit' => (bool) $this->allows_edit,
            'settings' => $this->settings ?? [],
            'is_active' => (bool) $this->is_active,
            'submissions_count' => $this->whenCounted('submissions'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
