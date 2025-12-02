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
            'role_id' => 'required|exists:roles,id',

            // Bank məlumatları
            'currency' => 'required|string|max:10',
            'bank_name' => 'required|string|max:255',
            'branch_code' => 'nullable|string|max:50',
            'bank_voen' => 'nullable|string|max:50',
            'swift_code' => 'nullable|string|max:50',
            'correspondent_account' => 'nullable|string|max:100',
            'beneficiary_name' => 'required|string|max:255',
            'beneficiary_account' => 'required|string|max:100',
            'beneficiary_voen' => 'nullable|string|max:50',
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
        ];
    }
}
