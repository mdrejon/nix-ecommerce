<?php

namespace Modules\Shipping\Models;

use App\Support\Traits\HasSlug;
use Illuminate\Database\Eloquent\Model;

class ShippingClass extends Model
{
    use HasSlug;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];
}
