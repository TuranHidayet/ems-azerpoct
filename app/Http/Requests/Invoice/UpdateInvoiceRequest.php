<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $invoiceId = $this->route('invoice');

        return [
            'order_id' => 'sometimes|exists:orders,id',
            'invoice_number' => 'sometimes|string|unique:invoices,invoice_number,' . $invoiceId,
            'barcode' => 'sometimes|string|unique:invoices,barcode,' . $invoiceId,
            'is_processed' => 'sometimes|boolean',
            'processed_at' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.exists' => 'Bu ID-yə uyğun sifariş mövcud deyil.',
            'invoice_number.unique' => 'Bu qaimə nömrəsi artıq mövcuddur.',
            'barcode.unique' => 'Bu barkod artıq mövcuddur.',
        ];
    }
}
