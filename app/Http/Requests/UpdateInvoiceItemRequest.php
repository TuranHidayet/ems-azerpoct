<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => 'sometimes|exists:invoices,id',
            'product_name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'quantity' => 'sometimes|integer|min:1',
            'total' => 'sometimes|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_id.exists' => 'Bu ID-yə uyğun qaimə mövcud deyil.',
            'product_name.string' => 'Məhsul adı düzgün formatda olmalıdır.',
            'price.numeric' => 'Qiymət rəqəm olmalıdır.',
            'quantity.integer' => 'Miqdar tam ədəd olmalıdır.',
            'total.numeric' => 'Ümumi məbləğ rəqəm olmalıdır.',
        ];
    }
}
