<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $fillable = [
        'is_visible',
        'code',
        'name',
        'image',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
    ];
}
