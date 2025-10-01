<?php

namespace App\Services;

use App\Models\FinancialInvoice;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinancialInvoiceBuilderService
{

    public function listInvoices(array $filters = [], int $perPage = 20)
    {
        $query = FinancialInvoice::query();

        if (!empty($filters['client_name'])) {
            $query->where('client_name', 'like', '%' . $filters['client_name'] . '%');
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (!empty($filters['period_start'])) {
            $query->whereDate('period_start', '>=', $filters['period_start']);
        }

        if (!empty($filters['period_end'])) {
            $query->whereDate('period_end', '<=', $filters['period_end']);
        }

        return $query->with('items')->paginate($perPage);
    }
}
