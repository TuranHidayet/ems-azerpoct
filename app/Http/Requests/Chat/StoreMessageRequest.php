<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id'    => ['required', 'integer', 'exists:orders,id'],
            'text'        => ['required', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required'    => 'Sifariş ID mütləqdir.',
            'order_id.exists'      => 'Belə sifariş mövcud deyil.',
            'receiver_id.required' => 'Qəbul edən istifadəçi mütləqdir.',
            'receiver_id.exists'   => 'Belə istifadəçi tapılmadı.',
            'text.required'        => 'Mesaj mətni boş ola bilməz.',
        ];
    }
}
