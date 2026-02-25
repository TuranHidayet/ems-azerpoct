<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_id' => 'sometimes|exists:order_sources,id',
            'user_code' => 'nullable|string|exists:users,user_code',
            'company_name' => 'nullable|string|max:255',
            'sender_name' => $this->filled('user_code') ? ['nullable'] : ['required', 'string', 'max:255'],
            'sender_phone' => $this->filled('user_code') ? ['nullable'] : ['required', 'string', 'max:20'],
            'sender_address' => $this->filled('user_code') ? ['nullable'] : ['required', 'string'],
            'sender_email' => ['nullable','email',function ($attribute, $value, $fail) {
                $company = $this->input('company_name');
                if (!empty($company) && empty($value)) {
                    $fail('Şirkət adı varsa, göndərən emaili mütləq olmalıdır.');
                }
            }],
            'sender_building' => 'nullable|string|max:50',
            'sender_floor' => 'nullable|string|max:10',
            'sender_apartment' => 'nullable|string|max:10',
            'receiver_name' => 'required|string|max:255',
            'receiver_phone' => 'required|string|max:50',
            'receiver_address' => 'required|string|max:255',
            'receiver_email' => 'nullable|email|max:255',
            'receiver_building' => 'nullable|string|max:50',
            'receiver_floor' => 'nullable|string|max:10',
            'receiver_apartment' => 'nullable|string|max:10',
            'delivery_type_id' => 'required|exists:delivery_types,id',
            'package_type_id'  => 'required|exists:package_types,id',
            'weight' => 'nullable|numeric|min:0|max:30',
            'dimensions' => 'nullable|string|max:255',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'instructions' => 'nullable|string|max:500',
            'extra_services' => 'nullable|array',
            'created_by' => 'nullable|integer|exists:users,id',
            'delivery_date' => 'nullable|date',
            'delivery_time' => 'nullable',
            'received_by' => 'nullable|string|max:255',
            'receiver_signature' => 'nullable|string',
            'delivery_note' => 'nullable|string',
            'courier_id' => 'nullable|integer|exists:users,id',
            'promo_code' => 'nullable|string|max:50',
            'invoice_number' => 'nullable|string|max:50',
            'invoice_image' => 'nullable|string',
            'sms_notification' => 'nullable|boolean',
            'distance_km' => 'required|numeric|min:0.1',
            'sender_lat' => 'nullable|numeric',
            'sender_lng' => 'nullable|numeric',
            'receiver_lat' => 'nullable|numeric',
            'receiver_lng' => 'nullable|numeric',
        ];
    }

    public function messages(): array
    {
        return [
            'source_id.exists' => 'Seçilmiş mənbə mövcud deyil.',
            'user_code.exists' => 'İstifadəçi kodu tapılmadı.',
            'company_name.max' => 'Şirkət adı maksimum 255 simvol ola bilər.',
            'sender_name.required' => 'Göndərənin adı daxil edilməyib.',
            'sender_name.max' => 'Göndərənin adı maksimum 255 simvol ola bilər.',
            'sender_phone.required' => 'Göndərənin telefonu daxil edilməyib.',
            'sender_phone.max' => 'Göndərənin telefonu maksimum 20 simvol ola bilər.',
            'sender_address.required' => 'Göndərənin ünvanı daxil edilməyib.',
            'sender_email.email' => 'Göndərənin emaili düzgün formatda olmalıdır.',
            'sender_building.max' => 'Bina məlumatı maksimum 50 simvol ola bilər.',
            'sender_floor.max' => 'Mərtəbə məlumatı maksimum 10 simvol ola bilər.',
            'sender_apartment.max' => 'Mənzil məlumatı maksimum 10 simvol ola bilər.',
            'receiver_name.required' => 'Alıcının adı daxil edilməyib.',
            'receiver_name.max' => 'Alıcının adı maksimum 255 simvol ola bilər.',
            'receiver_phone.required' => 'Alıcının telefonu daxil edilməyib.',
            'receiver_phone.max' => 'Alıcının telefonu maksimum 20 simvol ola bilər.',
            'receiver_address.required' => 'Alıcının ünvanı daxil edilməyib.',
            'receiver_address.max' => 'Alıcının ünvanı maksimum 255 simvol ola bilər.',
            'receiver_email.email' => 'Alıcının emaili düzgün formatda olmalıdır.',
            'receiver_building.max' => 'Bina məlumatı maksimum 50 simvol ola bilər.',
            'receiver_floor.max' => 'Mərtəbə məlumatı maksimum 10 simvol ola bilər.',
            'receiver_apartment.max' => 'Mənzil məlumatı maksimum 10 simvol ola bilər.',
            'delivery_type_id.required' => 'Çatdırılma tipi seçilməyib.',
            'delivery_type_id.exists' => 'Seçilmiş çatdırılma tipi mövcud deyil.',
            'package_type_id.required' => 'Paket tipi seçilməyib.',
            'package_type_id.exists' => 'Seçilmiş paket tipi mövcud deyil.',
            'weight.numeric' => 'Çəki rəqəm formatında olmalıdır.',
            'weight.min' => 'Çəki minimum 0 ola bilər.',
            'weight.max' => 'Çəki maksimum 30 ola bilər.',
            'dimensions.max' => 'Ölçülər maksimum 255 simvol ola bilər.',
            'payment_method_id.required' => 'Ödəniş metodu seçilməyib.',
            'payment_method_id.exists' => 'Seçilmiş ödəniş metodu mövcud deyil.',
            'instructions.max' => 'Təlimatlar maksimum 500 simvol ola bilər.',
            'extra_services.array' => 'Əlavə xidmətlər düzgün formatda olmalıdır.',
            'created_by.exists' => 'Yaradıcı istifadəçi mövcud deyil.',
            'delivery_date.date' => 'Çatdırılma tarixi düzgün formatda olmalıdır.',
            'received_by.max' => 'Qəbulu edən məlumatı maksimum 255 simvol ola bilər.',
            'courier_id.exists' => 'Seçilmiş kuryer mövcud deyil.',
            'promo_code.max' => 'Promo kod maksimum 50 simvol ola bilər.',
            'invoice_number.max' => 'Faktura nömrəsi maksimum 50 simvol ola bilər.',
            'distance_km.required' => 'Məsafə daxil edilməyib.',
            'distance_km.numeric' => 'Məsafə rəqəm formatında olmalıdır.',
            'distance_km.min' => 'Məsafə minimum 0.1 km ola bilər.',
            'sender_lat.numeric' => 'Göndərən koordinatı düzgün formatda olmalıdır.',
            'sender_lng.numeric' => 'Göndərən koordinatı düzgün formatda olmalıdır.',
            'receiver_lat.numeric' => 'Alıcı koordinatı düzgün formatda olmalıdır.',
            'receiver_lng.numeric' => 'Alıcı koordinatı düzgün formatda olmalıdır.',
        ];
    }
}
