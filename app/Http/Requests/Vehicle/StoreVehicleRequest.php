<?php

namespace App\Http\Requests\Vehicle;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:vehicles,name'
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nəqliyyat vasitəsinin adı daxil edilməlidir.',
            'name.unique' => 'Bu nəqliyyat artıq mövcuddur.'
        ];
    }
}
