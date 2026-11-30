<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'language_code',
        'group',
        'key',
        'value',
    ];
}
