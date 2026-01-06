<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class UserFilterService
{
    public function filter(array $filters)
    {
        $query = User::with('role', 'passwordLogs')
            ->where('is_deleted', 0);

        if (empty($filters['role'])) {
            $query->where(function ($q) {
                $q->whereDoesntHave('role')
                    ->orWhereHas('role', function ($q2) {
                        $q2->whereNotIn('name', [
                            'admin',
                            'dispatcher',
                            'courier',
                            'operator'
                        ]);
                    });
            });
        }

        if (!empty($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (!empty($filters['email'])) {
            $query->where('email', 'like', '%' . $filters['email'] . '%');
        }

        if (!empty($filters['phone'])) {
            $query->where('phone', 'like', '%' . $filters['phone'] . '%');
        }

        if (!empty($filters['type'])) {
            $query->where('type', 'like', '%' . $filters['type'] . '%');
        }

        if (!empty($filters['address'])) {
            $query->where('address', 'like', '%' . $filters['address'] . '%');
        }

        if (!empty($filters['role'])) {
            $query->whereHas('role', function ($q) use ($filters) {
                $q->where('name', $filters['role']);
            });
        }

        if (!empty($filters['invoice'])) {
            $query->whereHas('invoices', function ($q) use ($filters) {
                $q->where('invoice_number', 'like', '%' . $filters['invoice'] . '%');
            });
        }

        if (!empty($filters['from']) && !empty($filters['to'])) {
            $query->whereBetween('created_at', [
                Carbon::parse($filters['from'])->startOfDay(),
                Carbon::parse($filters['to'])->endOfDay(),
            ]);
        }

        $query->orderBy(
            $filters['sort_field'] ?? 'created_at',
            $filters['sort_direction'] ?? 'desc'
        );

        return $query->paginate($filters['per_page'] ?? 20);
    }
}
