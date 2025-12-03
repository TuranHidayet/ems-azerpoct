<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CorporateRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20',
            'voen' => 'required|string|max:50',
            'password' => [
                'required',
                Password::min(8)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
            ],
            'role_id' => 'nullable|exists:roles,id',

            'address' => 'nullable|string|max:255',
            'building' => 'nullable|string|max:50',
            'floor' => 'nullable|string|max:50',
            'apartment' => 'nullable|string|max:50',

            // Bank məlumatları
            'currency' => 'required|string|max:10',
            'bank_name' => 'required|string|max:255',
            'bank_email' => 'nullable|email|max:255',
            'bank_phone' => 'nullable|string|max:20',
            'bank_address' => 'nullable|string|max:255',
            'branch_code' => 'nullable|string|max:50',
            'bank_voen' => 'nullable|string|max:50',
            'swift_code' => 'nullable|string|max:50',
            'correspondent_account' => 'nullable|string|max:100',
            'beneficiary_name' => 'required|string|max:255',
            'beneficiary_account' => 'required|string|max:100',
            'beneficiary_voen' => 'nullable|string|max:50',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Şirkət adı mütləqdir',
            'phone.required' => 'Telefon nömrəsi mütləqdir',
            'voen.required' => 'VÖEN mütləqdir',
            'currency.required' => 'Valyuta seçilməlidir',
            'bank_name.required' => 'Bank adı mütləqdir',
            'beneficiary_name.required' => 'Benefisiar adı mütləqdir',
            'beneficiary_account.required' => 'Hesab (IBAN) mütləqdir',
            'files.*.mimes' => 'Fayl formatı düzgün deyil. Yalnız pdf, jpg, jpeg, png ola bilər.',
            'files.*.max' => 'Fayl maksimum 5MB ola bilər.',

            'address.string' => 'Ünvan düzgün formatda olmalıdır',
            'address.max' => 'Ünvan maksimum 255 simvol ola bilər',
            'building.string' => 'Bina düzgün formatda olmalıdır',
            'building.max' => 'Bina maksimum 50 simvol ola bilər',
            'floor.string' => 'Mərtəbə düzgün formatda olmalıdır',
            'floor.max' => 'Mərtəbə maksimum 50 simvol ola bilər',
            'apartment.string' => 'Mənzil düzgün formatda olmalıdır',
            'apartment.max' => 'Mənzil maksimum 50 simvol ola bilər',
            'bank_email.email' => 'Bank email düzgün formatda olmalıdır',
            'bank_email.max' => 'Bank email maksimum 255 simvol ola bilər',
            'bank_phone.string' => 'Bank telefon düzgün formatda olmalıdır',
            'bank_phone.max' => 'Bank telefon maksimum 20 simvol ola bilər',
        ];
    }
}
