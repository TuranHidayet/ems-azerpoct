<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentStatusTranslation extends Model
{
    protected $fillable = [
        'payment_status_id',
        'locale',
        'name',
    ];

    public function paymentStatus()
    {
        return $this->belongsTo(PaymentStatus::class);
    }
}
