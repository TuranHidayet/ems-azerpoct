<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePackageTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('package_type');

        return [
            'name' => 'required|string|unique:package_types,name,' . ($this->package_type?->id ?? 'NULL') . ',id',
            'key' => 'required|string|unique:package_types,key,' . ($this->package_type?->id ?? 'NULL') . ',id',
            'description' => 'nullable|string',
        ];
    }
}
