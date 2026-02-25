<?php

namespace App\Http\Requests\Courier;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string|max:255',
            'email'        => 'nullable|email|unique:users,email',
            'phone'        => 'required|string|max:20|unique:users,phone',
            'password'     => 'required|string|min:6',
            'vehicle_id'   => 'required|integer|exists:vehicles,id',
            'plate_number' => 'nullable|string|max:250',
            'image' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Ad soyad daxil edilməlidir.',
            'email.required'     => 'Email daxil edilməlidir.',
            'email.email'        => 'Email düzgün formatda olmalıdır.',
            'email.unique'       => 'Bu email artıq istifadə olunur.',
            'phone.required'     => 'Telefon nömrəsi daxil edilməlidir.',
            'phone.unique'       => 'Bu nömrə artıq istifadə olunur.',
            'password.required'  => 'Şifrə daxil edilməlidir.',
            'password.min'       => 'Şifrə minimum 6 simvol olmalıdır.',
            'vehicle_id.required'=> 'Nəqliyyat vasitəsi seçilməlidir.',
            'vehicle_id.exists'  => 'Seçilmiş nəqliyyat vasitəsi mövcud deyil.',
        ];
    }
}
