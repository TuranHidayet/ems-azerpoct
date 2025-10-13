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
        $query = Order::query();

        // Status filter
        if (!empty($filters['status_id'])) {
            $query->where('status_id', $filters['status_id']);
        }

        // User filter
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        // Courier filter
        if (!empty($filters['courier_id'])) {
            $query->where('courier_id', $filters['courier_id']);
        }

        // Delivery type filter
        if (!empty($filters['delivery_type_id'])) {
            $query->where('delivery_type_id', $filters['delivery_type_id']);
        }

        // Package type filter
        if (!empty($filters['package_type_id'])) {
            $query->where('package_type_id', $filters['package_type_id']);
        }

        // Payment method filter
        if (!empty($filters['payment_method_id'])) {
            $query->where('payment_method_id', $filters['payment_method_id']);
        }

        // Price filter
        if (!empty($filters['price_min'])) {
            $query->where('price', '>=', $filters['price_min']);
        }

        if (!empty($filters['price_max'])) {
            $query->where('price', '<=', $filters['price_max']);
        }

        // Delivery date filter
        if (!empty($filters['delivery_date_from'])) {
            $query->whereDate('delivery_date', '>=', $filters['delivery_date_from']);
        }

        if (!empty($filters['delivery_date_to'])) {
            $query->whereDate('delivery_date', '<=', $filters['delivery_date_to']);
        }

        // Keyword search
        if (!empty($filters['keyword'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('company_name', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('sender_name', 'like', '%' . $filters['keyword'] . '%')
                    ->orWhere('receiver_name', 'like', '%' . $filters['keyword'] . '%');
            });
        }



        // Promo code filter
        if (!empty($filters['promo_code'])) {
            $query->where('promo_code', $filters['promo_code']);
        }

        if (!empty($filters['invoice'])) {
            $query->whereHas('invoice', function ($q) use ($filters) {
                $q->where('invoice_number', 'like', '%' . $filters['invoice'] . '%');
            });
        }

        // Sorting
        $sortField = $filters['sort_field'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = $filters['per_page'] ?? 20;
        return $query->paginate($perPage);
    }
}
