<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialInvoiceItem extends Model
{
    protected $fillable = [
        'financial_invoice_id',
        'order_id',
        'extra_service_id',
        'service_type',
        'description',
        'from_name',
        'from_address',
        'from_phone',
        'from_email',
        'to_name',
        'to_address',
        'to_phone',
        'to_email',
        'waybill_number',
        'pickup_at',
        'delivered_at',
        'amount_without_vat',
        'vat_amount',
        'amount_with_vat',
    ];

    protected $casts = [
        'pickup_at'  => 'datetime',
        'delivered_at' => 'datetime',
        'amount_without_vat' => 'decimal:2',
        'vat_amount'         => 'decimal:2',
        'amount_with_vat'    => 'decimal:2',
    ];

    public function invoice()
    {
        return $this->belongsTo(FinancialInvoice::class, 'financial_invoice_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function extraService()
    {
        return $this->belongsTo(\App\Models\ExtraService::class, 'extra_service_id');
    }
}
