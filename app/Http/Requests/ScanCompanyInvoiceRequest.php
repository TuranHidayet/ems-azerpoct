<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanCompanyInvoiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'barcode'    => 'required|string|max:50',
            'user_id' => 'required|exists:users,id',
        ];
    }
}
