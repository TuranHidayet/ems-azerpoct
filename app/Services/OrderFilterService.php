<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderFilterService
{
    public function filter(array $filters)
    {
        $user = auth()->user();

        $query = Order::with([
            'user:id,name',
            'courier:id,name',
            'deliveryType.translations:id,delivery_type_id,name',
            'packageType.translations:id,package_type_id,name',
            'paymentMethod.translations:id,payment_method_id,name',
            'status.translations:id,order_status_id,title',
            'invoice:id,order_id,invoice_number',
        ])->visibleFor($user);

        $query->where('is_deleted', $filters['is_deleted'] ?? 0);

        $query->when($filters['status_id'] ?? null, fn($q, $v) => $q->where('status_id', $v))
            ->when($filters['delivery_type_id'] ?? null, fn($q, $v) => $q->where('delivery_type_id', $v))
            ->when($filters['package_type_id'] ?? null, fn($q, $v) => $q->where('package_type_id', $v))
            ->when($filters['payment_method_id'] ?? null, fn($q, $v) => $q->where('payment_method_id', $v))
            ->when($filters['price_min'] ?? null, fn($q, $v) => $q->where('price', '>=', $v))
            ->when($filters['price_max'] ?? null, fn($q, $v) => $q->where('price', '<=', $v))
            ->when($filters['delivery_date_from'] ?? null, fn($q, $v) => $q->whereDate('delivery_date', '>=', $v))
            ->when($filters['delivery_date_to'] ?? null, fn($q, $v) => $q->whereDate('delivery_date', '<=', $v))
            ->when($filters['company_name'] ?? null, fn($q, $v) => $q->where('company_name', 'like', "%{$v}%"))
            ->when($filters['sender_name'] ?? null, fn($q, $v) => $q->where('sender_name', 'like', "%{$v}%"))
            ->when($filters['receiver_name'] ?? null, fn($q, $v) => $q->where('receiver_name', 'like', "%{$v}%"))
            ->when($filters['barcode'] ?? null, fn($q, $v) => $q->where('barcode', 'like', "%{$v}%"))
            ->when($filters['promo_code'] ?? null, fn($q, $v) => $q->where('promo_code', $v))
            ->when($filters['invoice_number'] ?? null, fn($q, $v) => $q->where('invoice_number', $v))
            ->when($filters['keyword'] ?? null, fn($q, $v) => $q->where(function($qq) use ($v) {
                $qq->where('company_name', 'like', "%{$v}%")
                    ->orWhere('sender_name', 'like', "%{$v}%")
                    ->orWhere('receiver_name', 'like', "%{$v}%");
            }));

        $query->leftJoin('delivery_types', 'orders.delivery_type_id', '=', 'delivery_types.id')
            ->leftJoin('delivery_type_translations as dtt', function($join) {
                $join->on('delivery_types.id', '=', 'dtt.delivery_type_id')
                    ->whereRaw('LOWER(dtt.name) = ?', ['təcili']);
            })
            ->addSelect('orders.*')
            ->addSelect(DB::raw('CASE WHEN dtt.id IS NOT NULL THEN 1 ELSE 0 END as is_urgent'))
            ->orderByDesc('is_urgent');

        $query->orderBy($filters['sort_field'] ?? 'created_at', $filters['sort_direction'] ?? 'desc');

        return $query->paginate($filters['per_page'] ?? 20);
    }
}
