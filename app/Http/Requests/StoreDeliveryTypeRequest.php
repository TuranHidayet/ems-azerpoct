<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeliveryTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'key'         => 'required|string|max:100|unique:delivery_types,key',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ];
    }
}
