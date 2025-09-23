<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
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
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255|unique:users,email,' . $this->route('user'),
            'phone' => 'sometimes|string|max:50',
            'address' => 'sometimes|nullable|string|max:255',
            'building' => 'sometimes|nullable|string|max:50',
            'floor' => 'sometimes|nullable|string|max:50',
            'apartment' => 'sometimes|nullable|string|max:50',
            'password' => 'sometimes|string|min:6|confirmed',
            'role_id' => 'sometimes|nullable|exists:roles,id',
        ];
    }
}
