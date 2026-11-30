<?php

namespace App\Http\Resources\Catalog;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Brand
 */
class BrandResource extends JsonResource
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
            'logo_id' => $this->logo_id,
            'logo_url' => $this->whenLoaded('logo', fn (): ?string => $this->logo?->url),
            'description' => $this->description,
            'website' => $this->website,
            'vendor_id' => $this->vendor_id,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'is_featured' => (bool) $this->is_featured,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
