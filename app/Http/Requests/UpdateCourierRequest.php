<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'nullable|string|max:255',
            'email'        => 'nullable|email|unique:users,email,' . $this->id,
            'phone'        => 'nullable|string|max:20|unique:users,phone,' . $this->id,
            'vehicle_id'   => 'nullable|integer|exists:vehicles,id',
            'plate_number' => 'nullable|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'email.email'        => 'Email düzgün formatda olmalıdır.',
            'email.unique'       => 'Bu email artıq istifadə olunur.',
            'phone.unique'       => 'Bu nömrə artıq istifadə olunur.',
            'vehicle_id.exists'  => 'Seçilmiş nəqliyyat vasitəsi mövcud deyil.',
        ];
    }
}
