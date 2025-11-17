<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {

        return [
            'name'          => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $this->route('courier'),
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $this->route('courier'),
            'vehicle_id'    => 'nullable|integer|exists:vehicles,id',
            'plate_number'  => 'nullable|string|max:250',
            'image' => 'nullable|regex:/^data:image\/(png|jpg|jpeg|webp);base64,/',
        ];
    }

    public function messages(): array
    {
        return [
            'email.email'        => 'Email düzgün formatda olmalıdır.',
            'vehicle_id.exists'  => 'Seçilmiş nəqliyyat vasitəsi mövcud deyil.',
        ];
    }
}
