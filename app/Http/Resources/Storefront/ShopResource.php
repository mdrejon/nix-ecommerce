<?php

namespace App\Http\Resources\Storefront;

use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $showPhone = (bool) app(SettingsRepository::class)->get('product.show_vendor_phone', false);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'formal_name' => $this->formal_name,
            'slug' => $this->slug,
            'url' => route('shop.show', $this->slug),
            'profile_url' => route('shop.profile', $this->slug),
            'logo_url' => $this->logo?->url,
            'cover_url' => $this->cover?->url,
            'description' => $this->description,
            'phone' => $showPhone ? $this->phone : null,
            'website' => $this->website,
            'address' => $this->address,
            'city_name' => $this->city?->name ?? $this->city_name,
            'state_name' => $this->state?->name,
            'country_name' => $this->country?->name,
            'social_links' => $this->social_links ?? [],
            'is_featured' => (bool) $this->is_featured,
            'is_verified' => (bool) $this->is_verified,
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => (int) $this->rating_count,
            'products_count' => (int) $this->products_count,
            'joined_at' => $this->approved_at?->toIso8601String() ?? $this->created_at?->toIso8601String(),
        ];
    }
}
