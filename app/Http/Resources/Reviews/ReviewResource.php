<?php

namespace App\Http\Resources\Reviews;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $images = $this->relationLoaded('media')
            ? $this->media->map(fn ($m): array => [
                'id' => $m->id,
                'url' => $m->url,
                'alt' => $m->alt,
            ])->values()->all()
            : [];

        return [
            'id' => $this->id,
            'rating' => (int) $this->rating,
            'title' => $this->title,
            'comment' => $this->comment,
            'status' => $this->status?->value ?? (string) $this->status,
            'status_label' => $this->status?->label(),
            'status_color' => $this->status?->color(),
            'is_verified_purchase' => (bool) $this->is_verified_purchase,
            'helpful_count' => (int) $this->helpful_count,
            'reply' => $this->reply,
            'replied_at' => $this->replied_at?->toIso8601String(),
            'images' => $images,
            'customer' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null,
            'product' => $this->product ? [
                'id' => $this->product->id,
                'name' => $this->product->name,
                'slug' => $this->product->slug,
            ] : null,
            'vendor' => $this->vendor ? [
                'id' => $this->vendor->id,
                'name' => $this->vendor->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
