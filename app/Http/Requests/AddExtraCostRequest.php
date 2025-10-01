<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddExtraCostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description'        => ['required', 'string', 'max:500'],
            'amount_without_vat' => ['required', 'numeric', 'min:0'],
        ];
    }
}
