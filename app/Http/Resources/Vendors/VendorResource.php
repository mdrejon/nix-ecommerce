<?php

namespace App\Http\Resources\Vendors;

use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Vendor
 */
class VendorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $owner = $this->relationLoaded('owner') ? $this->owner->first() : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'formal_name' => $this->formal_name,
            'slug' => $this->slug,
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'logo_id' => $this->logo_id,
            'logo_url' => $this->whenLoaded('logo', fn (): ?string => $this->logo?->url),
            'cover_id' => $this->cover_id,
            'cover_url' => $this->whenLoaded('cover', fn (): ?string => $this->cover?->url),
            'description' => $this->description,
            'address' => $this->address,
            'country_id' => $this->country_id,
            'state_id' => $this->state_id,
            'city_id' => $this->city_id,
            'city_name' => $this->city_name,
            'zip' => $this->zip,
            'social_links' => $this->social_links ?? [],
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'commission_rate' => $this->commission_rate,
            'is_featured' => (bool) $this->is_featured,
            'is_verified' => (bool) $this->is_verified,
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => (int) $this->rating_count,
            'products_count' => (int) ($this->products_count ?? 0),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'owner' => $owner ? [
                'id' => $owner->id,
                'name' => $owner->name,
                'email' => $owner->email,
                'phone' => $owner->phone,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
