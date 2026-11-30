<?php

namespace App\Http\Resources\Access;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'panel' => $this->panel?->value,
            'is_system' => (bool) $this->is_system,
            'permissions' => $this->whenLoaded('permissions', fn (): array => $this->permissions->pluck('name')->values()->all()),
            'users_count' => $this->whenCounted('users'),
        ];
    }
}
