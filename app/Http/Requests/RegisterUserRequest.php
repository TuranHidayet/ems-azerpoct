<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterUserRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
            ],
            'role_id' => 'nullable|exists:roles,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Ad boş buraxıla bilməz',
            'name.string' => 'Ad düzgün formatda olmalıdır',
            'name.max' => 'Ad ən çox 255 simvol ola bilər',

            'email.required' => 'Email boş ola bilməz',
            'email.email' => 'Email düzgün formatda olmalıdır',
            'email.unique' => 'Bu email artıq istifadə olunub',

            'phone.string' => 'Telefon nömrəsi düzgün formatda olmalıdır',
            'phone.max' => 'Telefon nömrəsi maksimum 20 simvol ola bilər',

            'password.required' => 'Şifrə boş ola bilməz',
            'password.confirmed' => 'Şifrələr uyğun gəlmir',
            'password.min' => 'Şifrə ən az 8 simvol olmalıdır',
            'password.letters' => 'Şifrə ən az bir hərf içerməlidir',
            'password.mixedCase' => 'Şifrə həm böyük həm kiçik hərf içerməlidir',
            'password.numbers' => 'Şifrə ən az bir rəqəm içerməlidir',
            'password.symbols' => 'Şifrə ən az bir xüsusi simvol içerməlidir',

            'role_id.exists' => 'Seçilmiş rol mövcud deyil',
        ];
    }
}
