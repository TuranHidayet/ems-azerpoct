<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
            'user_code' => 'nullable|string|exists:users,user_code',
            'company_name' => 'nullable|string|max:255',
            'sender_name' => $this->filled('user_code') ? ['nullable'] : ['required', 'string', 'max:255'],
            'sender_phone' => $this->filled('user_code') ? ['nullable'] : ['required', 'string', 'max:20'],
            'sender_address' => $this->filled('user_code') ? ['nullable'] : ['required', 'string'],
            'sender_email'   => $this->filled('user_code') ? ['nullable', 'email'] : ['nullable', 'email'],
            'sender_building' => 'nullable|string|max:50',
            'sender_floor' => 'nullable|string|max:10',
            'sender_apartment' => 'nullable|string|max:10',

            // receiver
            'receiver_name' => 'required|string|max:255',
            'receiver_phone' => 'required|string|max:50',
            'receiver_address' => 'required|string|max:255',
            'receiver_email' => 'nullable|email|max:255',
            'receiver_building' => 'nullable|string|max:50',
            'receiver_floor' => 'nullable|string|max:10',
            'receiver_apartment' => 'nullable|string|max:10',

            // shipment
            'delivery_type' => 'required|integer|exists:delivery_types,id',
            'package_type'  => 'required|integer|exists:package_types,id',
            'weight' => 'nullable|numeric|min:0',
            'dimensions' => 'nullable|string|max:255',

            // payment
            'payment_method' => 'required|integer|exists:payment_methods,id',
            'price' => 'required|numeric|min:0',

            // extras
            'instructions' => 'nullable|string|max:500',
            'extra_services' => 'nullable|array',

            // status
            'created_by' => 'nullable|integer|exists:users,id',

            'qaime_number' => 'nullable|string|max:255',
            'delivery_date' => 'nullable|date',
            'delivery_time' => 'nullable',
            'received_by' => 'nullable|string|max:255',
            'delivery_note' => 'nullable|string',
            'courier_id' => 'nullable|integer|exists:users,id',
            'promo_code' => 'nullable|string|max:50',
            'invoice_image' => 'nullable|string|max:255',
            'sms_notification' => 'nullable|boolean',
        ];
    }
}
