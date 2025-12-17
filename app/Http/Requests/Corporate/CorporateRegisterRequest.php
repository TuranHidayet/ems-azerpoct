<?php

namespace App\Http\Requests\Corporate;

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
            'email' => 'required|email|unique:users,email,' . $this->id,
            'phone' => 'required|string|max:20',
            'voen' => 'nullable|string|max:50',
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
            'currency' => 'nullable|string|max:10',
            'bank_name' => 'nullable|string|max:255',
            'bank_email' => 'nullable|email|max:255',
            'bank_phone' => 'nullable|string|max:20',
            'bank_address' => 'nullable|string|max:255',
            'branch_code' => 'nullable|string|max:50',
            'bank_voen' => 'nullable|string|max:50',
            'swift_code' => 'nullable|string|max:50',
            'correspondent_account' => 'nullable|string|max:100',
            'beneficiary_name' => 'nullable|string|max:255',
            'beneficiary_account' => 'nullable|string|max:100',
            'beneficiary_voen' => 'nullable|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Şirkət adı mütləqdir',
            'phone.required' => 'Telefon nömrəsi mütləqdir',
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
