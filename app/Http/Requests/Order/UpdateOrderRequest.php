<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_id' => 'sometimes|exists:order_sources,id',

            // sender
            'user_code' => 'sometimes|nullable|string|exists:users,user_code',
            'company_name' => 'sometimes|nullable|string|max:255',
            'sender_name' => 'sometimes|string|max:255',
            'sender_phone' => 'sometimes|string|max:50',
            'sender_address' => 'sometimes|string|max:255',
            'sender_email' => 'sometimes|nullable|email|max:255',
            'sender_building' => 'sometimes|nullable|string|max:50',
            'sender_floor' => 'sometimes|nullable|string|max:10',
            'sender_apartment' => 'sometimes|nullable|string|max:10',

            // receiver
            'receiver_name' => 'sometimes|string|max:255',
            'receiver_phone' => 'sometimes|string|max:50',
            'receiver_address' => 'sometimes|string|max:255',
            'receiver_email' => 'sometimes|nullable|email|max:255',
            'receiver_building' => 'sometimes|nullable|string|max:50',
            'receiver_floor' => 'sometimes|nullable|string|max:10',
            'receiver_apartment' => 'sometimes|nullable|string|max:10',

            // shipment
            'delivery_type_id' => 'sometimes|integer|exists:delivery_types,id',
            'package_type_id'  => 'sometimes|integer|exists:package_types,id',
            'weight' => 'sometimes|nullable|numeric|min:0',
            'dimensions' => 'sometimes|nullable|string|max:255',

            // payment
            'payment_method_id' => 'sometimes|integer|exists:payment_methods,id',
            'price' => 'sometimes|numeric|min:0',

            // extras
            'instructions' => 'sometimes|nullable|string|max:500',
            'extra_services' => 'sometimes|array',
            'extra_services.*' => 'integer|exists:extra_services,id',

            // status
            'status_id' => 'sometimes|exists:order_statuses,id',

            'delivery_date' => 'nullable|date',
            'delivery_time' => 'nullable',
            'received_by' => 'nullable|string|max:255',
            'delivery_note' => 'nullable|string',
            'courier_id' => 'nullable|integer|exists:users,id',
            'promo_code' => 'nullable|string|max:50',
            'invoice_number' => 'nullable|string|max:50',
            'invoice_image' => 'nullable|string|max:255',
            'sms_notification' => 'nullable|boolean',
            'distance_km' => 'sometimes|nullable|numeric|min:0',
        ];
    }
}
