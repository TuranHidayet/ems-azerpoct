<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePermissionRequest extends FormRequest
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
            'key' => 'required|string|unique:permissions,key',
            'name' => 'required|string|max:255|unique:permissions,name',
            'description' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'İcazə adı boş buraxıla bilməz',
            'name.unique' => 'Bu icazə artıq mövcuddur',
            'name.string' => 'İcazə adı düzgün formatda olmalıdır',
            'name.max' => 'İcazə adı maksimum 255 simvol ola bilər',
        ];
    }
}
