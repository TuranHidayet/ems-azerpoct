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
            'qaime_number' => 'sometimes|nullable|string|max:255',
            'delivery_date' => 'sometimes|nullable|date',
            'delivery_time' => 'sometimes|nullable',
            'received_by' => 'sometimes|nullable|string|max:255',
            'delivery_note' => 'sometimes|nullable|string',
            'courier_id' => 'sometimes|nullable|integer|exists:users,id',
            'promo_code' => 'sometimes|nullable|string|max:50',
            'invoice_image' => 'sometimes|nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'sms_notification' => 'sometimes|nullable|boolean',
            'status_id' => 'sometimes|nullable|exists:order_statuses,id',
        ];
    }
}
