<?php

namespace Modules\Tax\Models;

use App\Support\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxClass extends Model
{
    use HasSlug;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(TaxRate::class)->orderBy('priority')->orderBy('sort_order')->orderBy('id');
    }
}
