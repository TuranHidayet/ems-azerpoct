<?php

namespace App\Http\Requests\ExtraService;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExtraServiceRequest extends FormRequest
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
        $extraServiceId = $this->route('extra_service')->id ?? null;

        return [
            'key' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('extra_services', 'key')->ignore($extraServiceId),
            ],
            'price' => 'sometimes|numeric|min:0',
            'translations' => 'sometimes|array',
            'translations.*.name' => 'required|string|max:255',
            'translations.*.description' => 'nullable|string',
        ];
    }
}
