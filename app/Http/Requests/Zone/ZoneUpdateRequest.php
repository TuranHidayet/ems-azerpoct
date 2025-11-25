<?php

namespace App\Http\Requests\Zone;

use Illuminate\Foundation\Http\FormRequest;

class ZoneUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100|unique:zones,name,' . $this->zone->id,
            'km_limit' => 'required|numeric|min:0',
            'is_active' => 'required|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Zona adı mütləqdir.',
            'name.unique' => 'Bu zona adı artıq mövcuddur.',
            'km_limit.required' => 'Km limiti mütləqdir.',
            'km_limit.numeric' => 'Km limiti rəqəm olmalıdır.',
            'is_active.required' => 'Status mütləq göstərilməlidir.',
            'is_active.boolean' => 'Status yalnız 0 və ya 1 ola bilər.',
        ];
    }
}
