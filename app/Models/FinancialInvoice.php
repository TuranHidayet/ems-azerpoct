<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialInvoice extends Model
{
    protected $fillable = [
        'client_id',
        'client_name',
        'invoice_number',
        'period_start',
        'period_end',
        'due_date',
        'status',
        'paid_at',
        'payment_method',
        'currency',
        'total_without_vat',
        'total_vat',
        'total_with_vat',
        'created_by',
        'notes',
        'pdf_path',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end'   => 'date',
        'due_date'     => 'date',
        'paid_at' => 'datetime',
        'total_without_vat' => 'decimal:2',
        'total_vat'         => 'decimal:2',
        'total_with_vat'    => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(FinancialInvoiceItem::class);
    }

    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function markPaid(): void
    {
        $this->update(['status' => 'paid']);
    }

    public function markUnpaid(): void
    {
        $this->update(['status' => 'unpaid']);
    }

    public function markOverdue(): void
    {
        $this->update(['status' => 'overdue']);
    }

    public function paymentStatus()
    {
        return $this->belongsTo(PaymentStatus::class, 'payment_status_id');
    }

    public function recalcTotals(): void
    {
        $without = $this->items()->sum('amount_without_vat');
        $vat     = $this->items()->sum('vat_amount');
        $with    = $this->items()->sum('amount_with_vat');

        $this->update([
            'total_without_vat' => $without,
            'total_vat'         => $vat,
            'total_with_vat'    => $with,
        ]);
    }
}
