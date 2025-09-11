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
            'source' => 'required|in:dashboard,mobile_app,api,excel',
            'customer_type' => 'required|in:individual,corporate',

            // sender
            'sender_name' => 'required|string|max:255',
            'sender_phone' => 'required|string|max:50',
            'sender_address' => 'required|string|max:255',
            'sender_email' => 'nullable|email|max:255',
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
            'delivery_type' => 'required|in:urgent,same_day,scheduled',
            'package_type' => 'required|in:document,parcel,heavy',
            'weight' => 'nullable|numeric|min:0',
            'dimensions' => 'nullable|string|max:255',

            // payment
            'payment_method' => 'required|in:cash,card,invoice',
            'is_paid' => 'required|boolean',
            'price' => 'required|numeric|min:0',

            // extras
            'instructions' => 'nullable|string|max:500',
            'extra_services' => 'nullable|array',

            // status
            'created_by' => 'nullable|integer|exists:users,id'
        ];
    }
}
