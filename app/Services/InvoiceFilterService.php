<?php

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class InvoiceFilterService
{
    public function filter(array $filters)
    {
        $query = Invoice::with([
            'order' => function ($q) use ($filters) {
                $locale = $filters['lang'] ?? app()->getLocale();

                $q->with([
                    'user:id,name',
                    'courier:id,name',
                    'deliveryType.translations' => fn($t) => $t->where('locale', $locale),
                    'packageType.translations' => fn($t) => $t->where('locale', $locale),
                    'paymentMethod.translations' => fn($t) => $t->where('locale', $locale),
                ]);
            },
            'items'
        ]);

        $query
            ->when($filters['invoice_number'] ?? null,
                fn($q, $v) => $q->where('invoice_number', 'like', "%{$v}%"))

            ->when($filters['barcode'] ?? null,
                fn($q, $v) => $q->where('barcode', 'like', "%{$v}%"))

            ->when(isset($filters['is_processed']),
                fn($q) => $q->where('is_processed', $filters['is_processed']))

            ->when($filters['created_from'] ?? null,
                fn($q, $v) => $q->whereDate('created_at', '>=', $v))

            ->when($filters['created_to'] ?? null,
                fn($q, $v) => $q->whereDate('created_at', '<=', $v));

        $query->whereHas('order', function ($q) use ($filters) {

            $q->when($filters['delivery_type_id'] ?? null,
                fn($qq, $v) => $qq->where('delivery_type_id', $v))

                ->when($filters['package_type_id'] ?? null,
                    fn($qq, $v) => $qq->where('package_type_id', $v))

                ->when($filters['payment_method_id'] ?? null,
                    fn($qq, $v) => $qq->where('payment_method_id', $v))

                ->when($filters['company_name'] ?? null,
                    fn($qq, $v) => $qq->where('company_name', 'like', "%{$v}%"))

                ->when($filters['sender_name'] ?? null,
                    fn($qq, $v) => $qq->where('sender_name', 'like', "%{$v}%"))

                ->when($filters['receiver_name'] ?? null,
                    fn($qq, $v) => $qq->where('receiver_name', 'like', "%{$v}%"))

                ->when($filters['tracking_number'] ?? null,
                    fn($qq, $v) => $qq->where('tracking_number', 'like', "%{$v}%"))

                ->when($filters['keyword'] ?? null, function ($qq) use ($filters) {
                    $v = $filters['keyword'];
                    $qq->where(function ($qk) use ($v) {
                        $qk->where('company_name', 'like', "%{$v}%")
                            ->orWhere('sender_name', 'like', "%{$v}%")
                            ->orWhere('receiver_name', 'like', "%{$v}%")
                            ->orWhere('tracking_number', 'like', "%{$v}%");
                    });
                });
        });

        $query->orderBy(
            $filters['sort_field'] ?? 'created_at',
            $filters['sort_direction'] ?? 'desc'
        );

        return $query->paginate($filters['per_page'] ?? 20);
    }
}
