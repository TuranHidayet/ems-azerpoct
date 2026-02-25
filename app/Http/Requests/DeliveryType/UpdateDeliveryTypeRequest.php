<?php

namespace App\Http\Requests\DeliveryType;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliveryTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => 'sometimes|required|string|max:255',
            'key'         => 'sometimes|required|string|max:100|unique:delivery_types,key,' . $this->delivery_type->id,
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ];
    }
}
