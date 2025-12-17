<?php

namespace App\Services;

use App\Models\LogEntry;

class LogFilterService
{
    public function filter(array $filters)
    {
        $query = LogEntry::query()->with('user:id,name,role_id');

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['username'])) {
            $query->where('username', 'like', '%' . $filters['username'] . '%');
        }

        if (!empty($filters['role_id'])) {
            $query->whereHas('user', function ($q) use ($filters) {
                $q->where('role_id', $filters['role_id']);
            });
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['level'])) {
            $query->where('level', $filters['level']);
        }

        if (!empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (!empty($filters['model'])) {
            $query->where('model', $filters['model']);
        }

        if (!empty($filters['model_id'])) {
            $query->where('model_id', $filters['model_id']);
        }

        if (!empty($filters['ip'])) {
            $query->where('ip', 'like', '%' . $filters['ip'] . '%');
        }

        if (!empty($filters['route'])) {
            $query->where('route', 'like', '%' . $filters['route'] . '%');
        }

        if (!empty($filters['url'])) {
            $query->where('url', 'like', '%' . $filters['url'] . '%');
        }

        if (!empty($filters['description'])) {
            $query->where('description', 'like', '%' . $filters['description'] . '%');
        }

        if (!empty($filters['tags'])) {
            $query->where('tags', 'like', '%' . $filters['tags'] . '%');
        }

        if (!empty($filters['created_from']) && !empty($filters['created_to'])) {
            $query->whereBetween('created_at', [
                $filters['created_from'] . ' 00:00:00',
                $filters['created_to'] . ' 23:59:59',
            ]);
        }

        $allowedSortFields = [
            'id',
            'created_at',
            'type',
            'level',
            'action',
        ];

        $sortField = in_array($filters['sort_field'] ?? '', $allowedSortFields)
            ? $filters['sort_field']
            : 'created_at';

        $sortDirection = in_array($filters['sort_direction'] ?? '', ['asc', 'desc'])
            ? $filters['sort_direction']
            : 'desc';

        $query->orderBy($sortField, $sortDirection);

        $perPage = $filters['per_page'] ?? 20;

        return $query->paginate($perPage);
    }
}
