<?php

namespace App\Models;

use App\Enums\Panel;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $fillable = [
        'name',
        'guard_name',
        'display_name',
        'panel',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'panel' => Panel::class,
            'is_system' => 'boolean',
        ];
    }
}
