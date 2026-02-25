<?php

namespace App\Http\Requests\Invoice;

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
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'Sifariş ID-si seçilməlidir.',
            'order_id.exists' => 'Bu ID-yə uyğun sifariş mövcud deyil.',
        ];
    }
}
