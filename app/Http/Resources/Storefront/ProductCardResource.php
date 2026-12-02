<?php

namespace App\Http\Resources\Storefront;

use App\Enums\BackorderPolicy;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inStock = ! $this->manage_stock
            || $this->backorders !== BackorderPolicy::No
            || ($this->stock_status !== StockStatus::OutOfStock && (int) $this->stock_qty > 0);

        $hoverMedia = $this->relationLoaded('media')
            ? $this->media->first(fn ($m): bool => (int) $m->id !== (int) $this->thumbnail_id)
            : null;

        $badges = [];
        if ($this->is_featured) {
            $badges[] = ['type' => 'featured', 'label' => __('Featured')];
        }
        if ($this->is_on_sale && $this->discount_percent > 0) {
            $badges[] = ['type' => 'sale', 'label' => '-'.$this->discount_percent.'%'];
        }
        if (! $inStock) {
            $badges[] = ['type' => 'out_of_stock', 'label' => __('Out of Stock')];
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'url' => route('products.show', $this->slug),
            // Cards are at most ~300 px wide: use the 600 px conversion instead of the full-size original.
            'thumb_url' => $this->thumbnail?->medium_url,
            'hover_url' => $hoverMedia?->medium_url,
            'regular_price' => (float) $this->regular_price,
            'sale_price' => $this->sale_price !== null ? (float) $this->sale_price : null,
            'effective_price' => (float) $this->effective_price,
            'min_price' => (float) ($this->min_price ?? $this->effective_price),
            'max_price' => (float) ($this->max_price ?? $this->effective_price),
            'discount_percent' => (int) $this->discount_percent,
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => (int) $this->rating_count,
            'in_stock' => $inStock,
            'is_variable' => $this->type === ProductType::Variable,
            'vendor' => $this->vendor ? [
                'id' => $this->vendor->id,
                'name' => $this->vendor->name,
                'slug' => $this->vendor->slug,
                'url' => route('shop.show', $this->vendor->slug),
            ] : null,
            'badges' => $badges,
        ];
    }
}
