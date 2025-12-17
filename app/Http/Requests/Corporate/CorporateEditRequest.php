<?php

namespace App\Http\Requests\Corporate;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;

class CorporateEditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Route-dan user ID-ni düzgün götür
        $userId = $this->route('corporate') ?? $this->route('id') ?? $this->input('id');

        return [
            // Əsas məlumatlar
            'name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId)
            ],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'voen' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'password' => [
                'nullable',
                'confirmed', // password_confirmation fieldini də yoxlayır
                Password::min(8)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
            ],
            'role_id' => ['nullable', 'exists:roles,id'],

            // Ünvan məlumatları
            'address' => ['nullable', 'string', 'max:500'],
            'building' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:200'],
            'apartment' => ['nullable', 'string', 'max:50'],

            // Bank məlumatları
            'currency' => ['nullable', 'string', 'in:AZN,USD,EUR,TRY'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_email' => ['nullable', 'email', 'max:255'],
            'bank_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'bank_address' => ['nullable', 'string', 'max:500'],
            'branch_code' => ['nullable', 'string', 'max:50'],
            'bank_voen' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'swift_code' => ['nullable', 'string', 'max:11', 'regex:/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
            'correspondent_account' => ['nullable', 'string', 'max:34', 'regex:/^[A-Z0-9]+$/'],
            'beneficiary_name' => ['nullable', 'string', 'max:255'],
            'beneficiary_account' => ['nullable', 'string', 'max:34', 'regex:/^[A-Z0-9]+$/'],
            'beneficiary_voen' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            // Əsas məlumatlar
            'name.string' => 'Ad düzgün formatda olmalıdır',
            'name.max' => 'Ad maksimum 255 simvol ola bilər',
            'email.email' => 'Email düzgün formatda olmalıdır',
            'email.unique' => 'Bu email artıq istifadə olunur',
            'email.max' => 'Email maksimum 255 simvol ola bilər',
            'phone.regex' => 'Telefon nömrəsi düzgün formatda olmalıdır',
            'phone.max' => 'Telefon maksimum 20 simvol ola bilər',
            'voen.regex' => 'VÖEN yalnız rəqəmlərdən ibarət olmalıdır',
            'voen.max' => 'VÖEN maksimum 50 simvol ola bilər',

            // Şifrə
            'password.confirmed' => 'Şifrə təsdiqi uyğun gəlmir',
            'password.min' => 'Şifrə minimum 8 simvol olmalıdır',
            'password.mixed_case' => 'Şifrədə böyük və kiçik hərflər olmalıdır',
            'password.letters' => 'Şifrədə hərflər olmalıdır',
            'password.numbers' => 'Şifrədə rəqəmlər olmalıdır',
            'password.symbols' => 'Şifrədə simvollar olmalıdır',

            'role_id.exists' => 'Seçilmiş rol mövcud deyil',

            // Ünvan
            'address.string' => 'Ünvan düzgün formatda olmalıdır',
            'address.max' => 'Ünvan maksimum 500 simvol ola bilər',
            'building.string' => 'Bina düzgün formatda olmalıdır',
            'building.max' => 'Bina maksimum 50 simvol ola bilər',
            'floor.integer' => 'Mərtəbə rəqəm olmalıdır',
            'floor.min' => 'Mərtəbə mənfi ola bilməz',
            'floor.max' => 'Mərtəbə maksimum 200 ola bilər',
            'apartment.string' => 'Mənzil düzgün formatda olmalıdır',
            'apartment.max' => 'Mənzil maksimum 50 simvol ola bilər',

            // Bank məlumatları
            'currency.in' => 'Valyuta AZN, USD, EUR və ya TRY olmalıdır',
            'bank_name.max' => 'Bank adı maksimum 255 simvol ola bilər',
            'bank_email.email' => 'Bank email düzgün formatda olmalıdır',
            'bank_email.max' => 'Bank email maksimum 255 simvol ola bilər',
            'bank_phone.regex' => 'Bank telefonu düzgün formatda olmalıdır',
            'bank_phone.max' => 'Bank telefonu maksimum 20 simvol ola bilər',
            'bank_address.max' => 'Bank ünvanı maksimum 500 simvol ola bilər',
            'branch_code.max' => 'Filial kodu maksimum 50 simvol ola bilər',
            'bank_voen.regex' => 'Bank VÖEN yalnız rəqəmlərdən ibarət olmalıdır',
            'bank_voen.max' => 'Bank VÖEN maksimum 50 simvol ola bilər',
            'swift_code.regex' => 'SWIFT kod düzgün formatda olmalıdır (məs: ABCDAZ22)',
            'swift_code.max' => 'SWIFT kod maksimum 11 simvol ola bilər',
            'correspondent_account.regex' => 'Müxbir hesab yalnız hərf və rəqəmlərdən ibarət olmalıdır',
            'correspondent_account.max' => 'Müxbir hesab maksimum 34 simvol ola bilər',
            'beneficiary_name.max' => 'Benefisiar adı maksimum 255 simvol ola bilər',
            'beneficiary_account.regex' => 'Benefisiar hesab yalnız hərf və rəqəmlərdən ibarət olmalıdır',
            'beneficiary_account.max' => 'Benefisiar hesab maksimum 34 simvol ola bilər',
            'beneficiary_voen.regex' => 'Benefisiar VÖEN yalnız rəqəmlərdən ibarət olmalıdır',
            'beneficiary_voen.max' => 'Benefisiar VÖEN maksimum 50 simvol ola bilər',
        ];
    }

    /**
     * Validation uğursuz olduqda xüsusi formatda response qaytarır
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            response()->json([
                'status' => 'error',
                'message' => 'Validasiya xətası',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}
