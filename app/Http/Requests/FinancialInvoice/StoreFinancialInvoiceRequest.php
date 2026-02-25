<?php

namespace App\Http\Requests\FinancialInvoice;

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

    public function messages(): array
    {
        return [
            'client_id.required' => 'Müştəri seçilməyib.',
            'period_start.date' => 'Başlanğıc tarixi düzgün formatda olmalıdır.',
            'period_end.date' => 'Bitmə tarixi düzgün formatda olmalıdır.',
            'period_end.after_or_equal' => 'Bitmə tarixi başlanğıc tarixindən gec və ya bərabər olmalıdır.',
            'due_date.date' => 'Ödəniş tarixi düzgün formatda olmalıdır.',
            'order_ids.array' => 'Sifarişlər düzgün formatda olmalıdır.',
            'order_ids.*.integer' => 'Sifariş ID-ləri rəqəm olmalıdır.',
            'order_ids.*.exists' => 'Seçilmiş sifariş mövcud deyil.',
            'notes.string' => 'Qeydlər mətn formatında olmalıdır.',
            'notes.max' => 'Qeydlər maksimum 2000 simvol ola bilər.',
            'payment_method.string' => 'Ödəniş metodu mətn formatında olmalıdır.',
            'payment_method.max' => 'Ödəniş metodu maksimum 50 simvol ola bilər.',
        ];
    }
}
