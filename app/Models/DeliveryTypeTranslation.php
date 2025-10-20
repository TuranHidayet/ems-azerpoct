<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryTypeTranslation extends Model
{
    protected $fillable = [
        'delivery_type_id',
        'locale',
        'name',
        'description',
    ];

    public function deliveryType()
    {
        return $this->belongsTo(DeliveryType::class);
    }
}
