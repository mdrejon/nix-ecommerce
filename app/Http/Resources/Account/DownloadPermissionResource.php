<?php

namespace App\Http\Resources\Account;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DownloadPermissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isExpired = $this->expires_at !== null && $this->expires_at->isPast();
        $isExhausted = $this->downloads_remaining !== null && $this->downloads_remaining <= 0;

        return [
            'id' => $this->id,
            'token' => $this->token,
            'downloads_remaining' => $this->downloads_remaining,
            'download_count' => $this->download_count,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'can_download' => ! $isExpired && ! $isExhausted,
            'download_url' => route('account.downloads.download', $this->token),
            'file_name' => $this->whenLoaded('productDownload', fn () => $this->productDownload?->name),
            'product_name' => $this->whenLoaded('orderItem', fn () => $this->orderItem?->product_name),
            'order_number' => $this->whenLoaded('orderItem', fn () => $this->orderItem?->order?->number),
        ];
    }
}
