<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user');
        return [
            'name'      => 'sometimes|string|max:255',
            'email'     => [
                'sometimes',
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone'     => 'sometimes|nullable|string|max:50',
            'address'   => 'sometimes|nullable|string|max:255',
            'building'  => 'sometimes|nullable|string|max:50',
            'floor'     => 'sometimes|nullable|string|max:50',
            'apartment' => 'sometimes|nullable|string|max:50',
            'password'  => 'sometimes|string|min:6|confirmed',
            'role_id'   => 'sometimes|nullable|exists:roles,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.string'   => 'Ad yalnız mətn ola bilər.',
            'name.max'      => 'Ad 255 simvoldan uzun ola bilməz.',

            'email.email'   => 'Düzgün email ünvanı daxil edin.',
            'email.max'     => 'Email 255 simvoldan uzun ola bilməz.',

            'phone.string'  => 'Telefon yalnız mətn ola bilər.',
            'phone.max'     => 'Telefon 50 simvoldan uzun ola bilməz.',

            'address.string' => 'Ünvan yalnız mətn ola bilər.',
            'address.max'    => 'Ünvan 255 simvoldan uzun ola bilməz.',

            'building.string' => 'Bina məlumatı yalnız mətn ola bilər.',
            'building.max'    => 'Bina məlumatı 50 simvoldan uzun ola bilməz.',

            'floor.string' => 'Mərtəbə yalnız mətn ola bilər.',
            'floor.max'    => 'Mərtəbə 50 simvoldan uzun ola bilməz.',

            'apartment.string' => 'Mənzil yalnız mətn ola bilər.',
            'apartment.max'    => 'Mənzil 50 simvoldan uzun ola bilməz.',

            'password.string'     => 'Şifrə yalnız mətn ola bilər.',
            'password.min'        => 'Şifrə minimum 6 simvoldan ibarət olmalıdır.',
            'password.confirmed'  => 'Şifrə təsdiqi uyğun deyil.',

            'role_id.exists' => 'Seçilmiş rol mövcud deyil.',
        ];
    }
}
