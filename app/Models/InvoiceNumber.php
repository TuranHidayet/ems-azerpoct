<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceNumber extends Model
{
    protected $fillable = [
        'number',
        'status',
        'used_order_id',
        'used_at'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'used_order_id');
    }
}
