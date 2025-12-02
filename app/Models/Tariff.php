<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $fillable = [
        'zone_id',
        'name',
        'delivery_type_id',
        'package_type_id',
        'weight_min',
        'weight_max',
        'base_price',
        'is_active'
    ];

    public function zone()
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }
}
