<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourierPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'courier_id',
        'order_id',
        'amount',
        'status',
        'pay_date',
    ];

    const STATUS_PENDING = 0;
    const STATUS_PAID = 1;
    const STATUS_CANCELLED = 2;

    public function courier()
    {
        return $this->belongsTo(CourierDetail::class, 'courier_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}

