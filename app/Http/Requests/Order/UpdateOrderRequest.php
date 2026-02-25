<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_id' => 'sometimes|exists:order_sources,id',
            'user_code' => 'sometimes|nullable|string|exists:users,user_code',
            'company_name' => 'sometimes|nullable|string|max:255',
            'sender_name' => 'sometimes|string|max:255',
            'sender_phone' => 'sometimes|string|max:50',
            'sender_address' => 'sometimes|string|max:255',
            'sender_email' => 'sometimes|nullable|email|max:255',
            'sender_building' => 'sometimes|nullable|string|max:50',
            'sender_floor' => 'sometimes|nullable|string|max:10',
            'sender_apartment' => 'sometimes|nullable|string|max:10',
            'receiver_name' => 'sometimes|string|max:255',
            'receiver_phone' => 'sometimes|string|max:50',
            'receiver_address' => 'sometimes|string|max:255',
            'receiver_email' => 'sometimes|nullable|email|max:255',
            'receiver_building' => 'sometimes|nullable|string|max:50',
            'receiver_floor' => 'sometimes|nullable|string|max:10',
            'receiver_apartment' => 'sometimes|nullable|string|max:10',
            'delivery_type_id' => 'sometimes|integer|exists:delivery_types,id',
            'package_type_id'  => 'sometimes|integer|exists:package_types,id',
            'weight' => 'sometimes|nullable|numeric|min:0',
            'dimensions' => 'sometimes|nullable|string|max:255',
            'payment_method_id' => 'sometimes|integer|exists:payment_methods,id',
            'price' => 'sometimes|numeric|min:0',
            'instructions' => 'sometimes|nullable|string|max:500',
            'extra_services' => 'sometimes|array',
            'extra_services.*' => 'integer|exists:extra_services,id',
            'status_id' => 'sometimes|exists:order_statuses,id',
            'delivery_date' => 'nullable|date',
            'delivery_time' => 'nullable',
            'received_by' => 'nullable|string|max:255',
            'delivery_note' => 'nullable|string',
            'courier_id' => 'nullable|integer|exists:users,id',
            'promo_code' => 'nullable|string|max:50',
            'invoice_number' => 'nullable|string|max:50',
            'invoice_image' => 'nullable|string|max:255',
            'sms_notification' => 'nullable|boolean',
            'distance_km' => 'sometimes|nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'source_id.exists' => 'Seçilmiş mənbə mövcud deyil.',
            'user_code.exists' => 'İstifadəçi kodu tapılmadı.',
            'company_name.max' => 'Şirkət adı maksimum 255 simvol ola bilər.',
            'sender_name.max' => 'Göndərənin adı maksimum 255 simvol ola bilər.',
            'sender_phone.max' => 'Göndərənin telefonu maksimum 50 simvol ola bilər.',
            'sender_address.max' => 'Göndərənin ünvanı maksimum 255 simvol ola bilər.',
            'sender_email.email' => 'Göndərənin emaili düzgün formatda olmalıdır.',
            'sender_building.max' => 'Bina məlumatı maksimum 50 simvol ola bilər.',
            'sender_floor.max' => 'Mərtəbə məlumatı maksimum 10 simvol ola bilər.',
            'sender_apartment.max' => 'Mənzil məlumatı maksimum 10 simvol ola bilər.',
            'receiver_name.max' => 'Alıcının adı maksimum 255 simvol ola bilər.',
            'receiver_phone.max' => 'Alıcının telefonu maksimum 50 simvol ola bilər.',
            'receiver_address.max' => 'Alıcının ünvanı maksimum 255 simvol ola bilər.',
            'receiver_email.email' => 'Alıcının emaili düzgün formatda olmalıdır.',
            'receiver_building.max' => 'Bina məlumatı maksimum 50 simvol ola bilər.',
            'receiver_floor.max' => 'Mərtəbə məlumatı maksimum 10 simvol ola bilər.',
            'receiver_apartment.max' => 'Mənzil məlumatı maksimum 10 simvol ola bilər.',
            'delivery_type_id.exists' => 'Seçilmiş çatdırılma tipi mövcud deyil.',
            'package_type_id.exists' => 'Seçilmiş paket tipi mövcud deyil.',
            'weight.numeric' => 'Çəki rəqəm formatında olmalıdır.',
            'weight.min' => 'Çəki minimum 0 ola bilər.',
            'dimensions.max' => 'Ölçülər maksimum 255 simvol ola bilər.',
            'payment_method_id.exists' => 'Seçilmiş ödəniş metodu mövcud deyil.',
            'price.numeric' => 'Qiymət rəqəm formatında olmalıdır.',
            'instructions.max' => 'Təlimatlar maksimum 500 simvol ola bilər.',
            'extra_services.array' => 'Əlavə xidmətlər düzgün formatda olmalıdır.',
            'extra_services.*.exists' => 'Seçilmiş əlavə xidmət mövcud deyil.',
            'status_id.exists' => 'Seçilmiş status mövcud deyil.',
            'received_by.max' => 'Qəbulu edən məlumatı maksimum 255 simvol ola bilər.',
            'courier_id.exists' => 'Seçilmiş kuryer mövcud deyil.',
            'promo_code.max' => 'Promo kod maksimum 50 simvol ola bilər.',
            'invoice_number.max' => 'Faktura nömrəsi maksimum 50 simvol ola bilər.',
            'invoice_image.max' => 'Faktura şəkli maksimum 255 simvol ola bilər.',
            'distance_km.numeric' => 'Məsafə rəqəm formatında olmalıdır.',
            'distance_km.min' => 'Məsafə minimum 0 ola bilər.',
        ];
    }
}
