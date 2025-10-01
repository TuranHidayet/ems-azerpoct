<?php

namespace App\Exports;

use App\Models\FinancialInvoice;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class FinancialInvoiceExport implements FromCollection, WithHeadings
{
    protected $invoiceId;

    public function __construct($invoiceId)
    {
        $this->invoiceId = $invoiceId;
    }

    public function collection()
    {
        $invoice = FinancialInvoice::with('items')->findOrFail($this->invoiceId);
        return $invoice->items->map(function($item) {
            return [
                'order_id' => $item->order_id,
                'service_type' => $item->service_type,
                'from_name' => $item->from_name,
                'from_address' => $item->from_address,
                'to_name' => $item->to_name,
                'to_address' => $item->to_address,
                'amount_without_vat' => $item->amount_without_vat,
                'vat_amount' => $item->vat_amount,
                'amount_with_vat' => $item->amount_with_vat,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Order ID',
            'Xidmət Növü',
            'From Name',
            'From Address',
            'To Name',
            'To Address',
            'Amount Without VAT',
            'VAT',
            'Total Amount'
        ];
    }
}
