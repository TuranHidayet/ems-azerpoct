<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFinancialInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id'      => ['required', function ($attribute, $value, $fail) {
                if ($value !== 'all' && !is_numeric($value)) {
                    $fail($attribute . ' must be an integer or "all".');
                }
            }],
            'period_start'  => ['nullable', 'date'],
            'period_end'    => ['nullable', 'date', 'after_or_equal:period_start'],
            'due_date'      => ['nullable', 'date'],
            'order_ids'     => ['nullable', 'array'],
            'order_ids.*'   => ['integer', 'exists:orders,id'],
            'notes'         => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ];
    }
}
