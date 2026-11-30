<?php

namespace App\Http\Resources\Catalog;

use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Attribute
 */
class AttributeResource extends JsonResource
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
            'is_filterable' => (bool) $this->is_filterable,
            'is_required' => (bool) $this->is_required,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
            'values_count' => $this->whenCounted('values'),
            'values' => $this->whenLoaded('values', fn (): array => $this->values->map(
                fn (AttributeValue $val): array => [
                    'id' => $val->id,
                    'value' => $val->value,
                    'slug' => $val->slug,
                    'color_code' => $val->color_code,
                    'image_id' => $val->image_id,
                    'image_url' => $val->relationLoaded('image') ? $val->image?->url : null,
                    'sort_order' => (int) $val->sort_order,
                ],
            )->values()->all()),
            'category_ids' => $this->whenLoaded('categories', fn (): array => $this->categories->pluck('id')->all()),
        ];
    }
}
