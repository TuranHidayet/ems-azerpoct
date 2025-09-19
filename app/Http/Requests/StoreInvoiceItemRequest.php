<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => 'required|exists:invoices,id',
            'product_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'total' => 'required|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_id.required' => 'Qaimə ID-si seçilməlidir.',
            'invoice_id.exists' => 'Bu ID-yə uyğun qaimə mövcud deyil.',
            'product_name.required' => 'Məhsul adı boş buraxılmamalıdır.',
            'price.required' => 'Qiymət daxil edilməlidir.',
            'quantity.required' => 'Miqdar daxil edilməlidir.',
            'total.required' => 'Ümumi məbləğ hesablanmalıdır.',
        ];
    }
}