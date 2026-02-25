<?php

namespace App\Http\Requests\PackageType;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePackageTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'translations' => 'sometimes|array',
            'translations.*.name' => 'required|string|max:255',
            'translations.*.description' => 'nullable|string',
        ];
    }
}
