<?php

namespace Modules\FormBuilder\Models;

use App\Enums\FormType;
use App\Enums\FormVisibility;
use App\Support\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    use HasSlug;

    public string $slugSource = 'name';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'type',
        'fields',
        'visibility',
        'allows_edit',
        'settings',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FormType::class,
            'visibility' => FormVisibility::class,
            'fields' => 'array',
            'settings' => 'array',
            'allows_edit' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class)->latest('id');
    }
}
