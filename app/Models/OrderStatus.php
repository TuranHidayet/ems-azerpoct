<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatus extends Model
{
    
    protected $fillable = [
        'key',
    ];

    public function translations()
    {
        return $this->hasMany(OrderStatusTranslation::class, 'order_status_id', 'id');
    }


    public function translate($locale = null)
    {
        $locale = $locale ?? app()->getLocale();

        return $this->translations()
            ->where('locale', $locale)
            ->first()
            ?? $this->translations()->where('locale', 'az')->first();
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'status_id');
    }
}
