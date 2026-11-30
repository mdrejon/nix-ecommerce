<?php

namespace App\Http\Resources\Catalog;

use App\Models\CustomField;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CustomField
 */
class CustomFieldResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity' => $this->entity?->value,
            'entity_label' => $this->entity?->label(),
            'name' => $this->name,
            'key' => $this->key,
            'type' => $this->type?->value,
            'type_label' => $this->type?->label(),
            'options' => $this->options ?? [],
            'default_value' => $this->default_value,
            'rules' => $this->rules,
            'access' => $this->access ?? [],
            'show_in' => $this->show_in ?? [],
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
