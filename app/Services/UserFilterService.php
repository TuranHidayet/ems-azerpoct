<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class UserFilterService
{
    /**
     * Users-ları filterləmək
     *
     * @param array $filters
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function filter(array $filters)
    {
        $query = User::with('role', 'passwordLogs')
            ->where('is_deleted', 0)
            ->where(function($q) {
                $q->whereDoesntHave('role')
                    ->orWhereHas('role', function($q2) {
                        $q2->where('name', '!=', 'admin')
                            ->where('name', '!=', 'dispatcher')
                            ->where('name', '!=', 'courier')
                            ->where('name', '!=', 'operator');
                    });
            });

        // Name filter
        if (!empty($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        // Email filter
        if (!empty($filters['email'])) {
            $query->where('email', 'like', '%' . $filters['email'] . '%');
        }

        // Phone filter
        if (!empty($filters['phone'])) {
            $query->where('phone', 'like', '%' . $filters['phone'] . '%');
        }


        if (!empty($filters['type'])) {
            $query->where('type', 'like', '%' . $filters['type'] . '%');
        }

        // Role filter
        if (!empty($filters['role_id'])) {
            $query->where('role_id', $filters['role_id']);
        }

        // Address filter
        if (!empty($filters['address'])) {
            $query->where('address', 'like', '%' . $filters['address'] . '%');
        }

        // Invoice number filter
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

        // Sorting
        $sortField = $filters['sort_field'] ?? 'created_at';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = $filters['per_page'] ?? 20;
        return $query->paginate($perPage);
    }
}
