<?php

namespace App\Http\Requests;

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
}
