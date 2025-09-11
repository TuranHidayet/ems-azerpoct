<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\OrderStatusLog;
use App\Models\OrderStatus;

class Order extends Model
{
    protected $fillable = [
        'source',
        'customer_type',

        // sender
        'sender_name',
        'sender_phone',
        'sender_address',
        'sender_email',
        'sender_building',
        'sender_floor',
        'sender_apartment',

        // receiver
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'receiver_email',
        'receiver_building',
        'receiver_floor',
        'receiver_apartment',

        // shipment
        'delivery_type',
        'package_type',
        'weight',
        'dimensions',

        // payment
        'payment_method',
        'is_paid',
        'price',

        // extras
        'instructions',
        'extra_services',
        'status_id',

        'created_by',
    ];


    protected $casts = [
        'extra_services' => 'array',
        'is_paid' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function status()
    {
        return $this->belongsTo(OrderStatus::class, 'status_id');
    }

}
