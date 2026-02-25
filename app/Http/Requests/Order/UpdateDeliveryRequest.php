<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'delivery_date' => 'sometimes|nullable|date',
            'delivery_time' => 'sometimes|nullable|string|max:10',
            'received_by' => 'sometimes|nullable|string|max:255',
            'delivery_note' => 'sometimes|nullable|string|max:500',
            'promo_code' => 'sometimes|nullable|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'delivery_date.date' => 'Çatdırılma tarixi düzgün formatda olmalıdır.',
            'delivery_time.string' => 'Çatdırılma vaxtı mətn formatında olmalıdır.',
            'delivery_time.max' => 'Çatdırılma vaxtı maksimum 10 simvol ola bilər.',
            'received_by.string' => 'Qəbulu edən mətn formatında olmalıdır.',
            'received_by.max' => 'Qəbulu edən maksimum 255 simvol ola bilər.',
            'delivery_note.string' => 'Çatdırılma qeydi mətn formatında olmalıdır.',
            'delivery_note.max' => 'Çatdırılma qeydi maksimum 500 simvol ola bilər.',
            'promo_code.string' => 'Promo kod mətn formatında olmalıdır.',
            'promo_code.max' => 'Promo kod maksimum 50 simvol ola bilər.',
        ];
    }
}
