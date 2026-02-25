<?php

namespace App\Http\Requests\FinancialInvoice;

use Illuminate\Foundation\Http\FormRequest;

class AddExtraCostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'extra_service_id' => ['nullable', 'exists:extra_services,id'],
            'description'        => ['required', 'string', 'max:500'],
            'amount_without_vat' => ['required', 'numeric', 'min:0'],
        ];
    }
}
