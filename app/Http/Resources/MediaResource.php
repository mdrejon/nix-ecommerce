<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url ?? null,
            'thumb_url' => $this->thumb_url ?? ($this->url ?? null),
            'medium_url' => $this->medium_url ?? ($this->url ?? null),
            'alt' => $this->alt,
            'name' => $this->original_name ?? $this->filename,
            'size' => $this->size,
            'mime' => $this->mime_type,
        ];
    }
}
