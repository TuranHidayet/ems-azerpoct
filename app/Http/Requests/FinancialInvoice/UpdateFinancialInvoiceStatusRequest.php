<?php

namespace App\Http\Requests\FinancialInvoice;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFinancialInvoiceStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'max:30'],
        ];
    }
}
