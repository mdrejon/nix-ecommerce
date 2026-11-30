<?php

namespace App\Models;

use App\Enums\TextDirection;
use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'flag',
        'direction',
        'is_default',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => TextDirection::class,
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
