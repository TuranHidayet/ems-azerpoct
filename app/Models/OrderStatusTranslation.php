<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusTranslation extends Model
{
    
    protected $fillable = [
        'order_status_id',
        'locale',
        'title',
    ];

    public function orderStatus()
    {
        return $this->belongsTo(OrderStatus::class);
    }
}
