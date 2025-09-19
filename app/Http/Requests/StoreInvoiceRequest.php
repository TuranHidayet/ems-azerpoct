<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => 'required|exists:orders,id',
            'invoice_number' => 'required|string|unique:invoices,invoice_number',
            'barcode' => 'required|string|unique:invoices,barcode',
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'Sifariş ID-si seçilməlidir.',
            'order_id.exists' => 'Bu ID-yə uyğun sifariş mövcud deyil.',
            'invoice_number.required' => 'Qaimə nömrəsi boş buraxılmamalıdır.',
            'invoice_number.unique' => 'Bu qaimə nömrəsi artıq mövcuddur.',
            'barcode.required' => 'Barkod boş buraxılmamalıdır.',
            'barcode.unique' => 'Bu barkod artıq mövcuddur.',
        ];
    }
}
