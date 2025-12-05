<?php

namespace App\Services;

use App\Models\Order;

class OrderFilterService
{
    /**
     * Order-ları filterləmək
     *
     * @param array $filters
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function filter(array $filters)
    {
        $query = Order::with([
            'user:id,name',
            'courier:id,name',
            'deliveryType.translations:id,delivery_type_id,name',
            'packageType.translations:id,package_type_id,name',
            'paymentMethod.translations:id,payment_method_id,name',
            'status.translations:id,order_status_id,title',
            'invoice:id,order_id,invoice_number',
        ]);

        $user = auth()->user();

        if ($user && $user->role?->name === 'corporate') {
            $query->where('created_by', $user->id);
        }

        if ($user && $user->role?->name === 'courier') {
            $query->where('courier_id', $user->id);
        }

        if (isset($filters['is_deleted'])) {
            $query->where('is_deleted', $filters['is_deleted']);
        } else {
            $query->where('is_deleted', 0);
        }

        if (!empty($filters['status_id'])) {
            $query->where('status_id', $filters['status_id']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['user_id_filter'])) {
            $query->where('user_id', $filters['user_id_filter']);
        }

        if (!empty($filters['created_by'])) {
            $query->where('created_by', $filters['created_by']);
        }

        if (!empty($filters['courier_id'])) {
            $query->where('courier_id', $filters['courier_id']);
        }

        if (!empty($filters['delivery_type_id'])) {
            $query->where('delivery_type_id', $filters['delivery_type_id']);
        }

        if (!empty($filters['package_type_id'])) {
            $query->where('package_type_id', $filters['package_type_id']);
        }

        if (!empty($filters['payment_method_id'])) {
            $query->where('payment_method_id', $filters['payment_method_id']);
        }

        if (!empty($filters['price_min'])) {
            $query->where('price', '>=', $filters['price_min']);
        }

        if (!empty($filters['price_max'])) {
            $query->where('price', '<=', $filters['price_max']);
        }

        if (!empty($filters['delivery_date_from'])) {
            $query->whereDate('delivery_date', '>=', $filters['delivery_date_from']);
        }

        if (!empty($filters['delivery_date_to'])) {
            $query->whereDate('delivery_date', '<=', $filters['delivery_date_to']);
        }

        if (!empty($filters['company_name'])) {
            $query->where('company_name', 'like', '%' . $filters['company_name'] . '%');
        }

        if (!empty($filters['sender_name'])) {
            $query->where('sender_name', 'like', '%' . $filters['sender_name'] . '%');
        }

        if (!empty($filters['receiver_name'])) {
            $query->where('receiver_name', 'like', '%' . $filters['receiver_name'] . '%');
        }

        if (!empty($filters['barcode'])) {
            $query->where('barcode', 'like', '%' . $filters['barcode'] . '%');
        }

        if (!empty($filters['keyword'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('company_name', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('sender_name', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('receiver_name', 'like', '%' . $filters['keyword'] . '%');
            });
        }

        if (!empty($filters['promo_code'])) {
            $query->where('promo_code', $filters['promo_code']);
        }

        if (!empty($filters['invoice_number'])) {
            $query->where('invoice_number', $filters['invoice_number']);
        }

        $sortField = $filters['sort_field'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        $perPage = $filters['per_page'] ?? 20;
        return $query->paginate($perPage);
    }
}
