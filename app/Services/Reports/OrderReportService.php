<?php

namespace App\Services\Reports;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OrderReportService
{
    public function getOrderStatistics($filter = null)
    {
        Log::info("Order report with filter: {$filter}");

        [$start, $end] = $this->getDateRange($filter);

        $orders = Order::query();

        if ($start && $end) {
            $orders->whereBetween('created_at', [$start, $end]);
        }

        $totalOrders = (clone $orders)->count();

        $completedOnTime = (clone $orders)
            ->whereHas('status', fn($q) => $q->where('key', 'delivered'))
            ->whereRaw("STR_TO_DATE(CONCAT(delivery_date, ' ', delivery_time), '%Y-%m-%d %H:%i:%s') <= expected_delivery_time")
            ->count();

        $delayed = (clone $orders)
            ->whereHas('status', fn($q) => $q->where('key', 'delivered'))
            ->whereRaw("STR_TO_DATE(CONCAT(delivery_date, ' ', delivery_time), '%Y-%m-%d %H:%i:%s') > expected_delivery_time")
            ->where('is_deleted', 0)
            ->count();

        $cancelled = (clone $orders)
            ->whereHas('status', fn($q) => $q->where('key', 'cancelled'))
            ->count();

        $active = (clone $orders)
            ->whereHas('status', fn($q) =>
            $q->whereIn('key', ['accepted', 'assigned', 'in_delivery'])
            )
            ->count();

        return [
            'filter' => $filter,
            'date_range' => [$start, $end],
            'totalOrders' => $totalOrders,
            'completedOnTime' => $completedOnTime,
            'delayed' => $delayed,
            'cancelled' => $cancelled,
            'active' => $active
        ];
    }

    private function getDateRange($filter)
    {
        $now = now();

        return match ($filter) {
            'today'     => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'week'      => [$now->copy()->subWeek()->startOfDay(), $now->copy()->endOfDay()],
            'month'     => [$now->copy()->subMonth()->startOfDay(), $now->copy()->endOfDay()],
            '3months'   => [$now->copy()->subMonths(3)->startOfDay(), $now->copy()->endOfDay()],
            '6months'   => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()->endOfDay()],
            'year'      => [$now->copy()->subYear()->startOfDay(), $now->copy()->endOfDay()],
            default     => [null, null],
        };
    }

    public function paymentMethodStatistics($filter = null)
    {
        [$start, $end] = $this->getDateRange($filter);

        $orders = Order::where('is_deleted', 0);

        if ($start && $end) {
            $orders->whereBetween('created_at', [$start, $end]);
        }

        $orderList = $orders->with('paymentMethod')->get();

        $totalOrders = $orderList->count();

        $grouped = $orderList
            ->groupBy(fn($o) => $o->paymentMethod->name ?? 'Unknown');

        $data = [];
        foreach ($grouped as $name => $items) {
            $count = $items->count();
            $data[$name] = [
                'count' => $count,
                'percentage' => $totalOrders > 0 ? round(($count / $totalOrders) * 100, 2) : 0
            ];
        }

        return [
            'filter' => $filter,
            'total_orders' => $totalOrders,
            'methods' => $data,
        ];
    }

    public function topCustomers(int $limit = 10, ?string $filter = null)
    {
        $query = Order::query()
            ->select(
                'user_id',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(price) as total_amount')
            )
            ->whereNotNull('user_id')
            ->where('is_deleted', 0)
            ->groupBy('user_id')
            ->orderByDesc('total_orders');

        if ($filter) {
            match ($filter) {
                'today'     => $query->whereDate('created_at', Carbon::today()),
                'yesterday' => $query->whereDate('created_at', Carbon::yesterday()),
                'week'      => $query->whereBetween('created_at', [
                    Carbon::now()->startOfWeek(),
                    Carbon::now()->endOfWeek()
                ]),
                'month'     => $query->whereMonth('created_at', Carbon::now()->month),
                '3months'   => $query->where('created_at', '>=', Carbon::now()->subMonths(3)),
                '6months'   => $query->where('created_at', '>=', Carbon::now()->subMonths(6)),
                'year'      => $query->whereYear('created_at', Carbon::now()->year),
                default     => null
            };
        }

        return $query
            ->with('user:id,name,phone')
            ->limit($limit)
            ->get();
    }

    public function operatorOrderCount(?string $filter = null)
    {
        $allowedRoles = ['admin', 'dispatcher', 'operator'];

        $query = Order::query()
            ->select(
                'created_by',
                DB::raw('COUNT(*) as total_orders')
            )
            ->whereNotNull('created_by')
            ->where('is_deleted', 0)
            ->whereHas('creator.role', function ($q) use ($allowedRoles) {
                $q->whereIn('name', $allowedRoles);
            })
            ->groupBy('created_by')
            ->orderByDesc('total_orders');

        if ($filter) {
            match ($filter) {
                'today'     => $query->whereDate('created_at', now()),
                'yesterday' => $query->whereDate('created_at', now()->subDay()),
                'week'      => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
                'month'     => $query->whereMonth('created_at', now()->month),
                '3months'   => $query->where('created_at', '>=', now()->subMonths(3)),
                '6months'   => $query->where('created_at', '>=', now()->subMonths(6)),
                'year'      => $query->whereYear('created_at', now()->year),
                default     => null
            };
        }

        return $query
            ->with('creator:id,name,role_id', 'creator.role:id,name,name')
            ->get();
    }

    public function deliveryTypeDistribution(?string $locale = 'az', ?string $filter = null)
    {
        $totalOrdersQuery = Order::query()
            ->where('is_deleted', 0);

        if ($filter) {
            $this->applyDateFilter($totalOrdersQuery, $filter);
        }

        $totalOrders = $totalOrdersQuery->count();

        if ($totalOrders === 0) {
            return [];
        }

        $query = Order::query()
            ->join('delivery_types', 'orders.delivery_type_id', '=', 'delivery_types.id')
            ->join('delivery_type_translations as dtt', function ($join) use ($locale) {
                $join->on('delivery_types.id', '=', 'dtt.delivery_type_id')
                    ->where('dtt.locale', $locale);
            })
            ->where('orders.is_deleted', 0)
            ->select(
                'orders.delivery_type_id',
                'dtt.name as delivery_type_name',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('ROUND((COUNT(*) / ' . $totalOrders . ') * 100, 2) as percentage')
            )
            ->groupBy('orders.delivery_type_id', 'dtt.name')
            ->orderByDesc('total_orders');

        if ($filter) {
            $this->applyDateFilter($query, $filter);
        }

        return $query->get();
    }

    private function applyDateFilter($query, string $filter): void
    {
        match ($filter) {
            'today'     => $query->whereDate('created_at', now()),
            'yesterday' => $query->whereDate('created_at', now()->subDay()),
            'week'      => $query->whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek()
            ]),
            'month'     => $query->whereMonth('created_at', now()->month),
            '3months'   => $query->where('created_at', '>=', now()->subMonths(3)),
            '6months'   => $query->where('created_at', '>=', now()->subMonths(6)),
            'year'      => $query->whereYear('created_at', now()->year),
            default     => null
        };
    }

    public function getCancelledOrdersReport()
    {
        $totalOrders = Order::count();
        $totalAmount = Order::sum('price');

        $cancelledOrders = Order::whereHas('status', fn($q) => $q->where('key', 'cancelled'))
            ->selectRaw('COUNT(*) as count, SUM(price) as amount')
            ->first();

        $cancelledCount = $cancelledOrders->count ?? 0;
        $cancelledAmount = $cancelledOrders->amount ?? 0;

        return [
            'total_orders' => $totalOrders,
            'total_amount' => $totalAmount,
            'cancelled' => [
                'count' => $cancelledCount,
                'amount' => $cancelledAmount,
                'count_percentage' => $totalOrders > 0 ? round(($cancelledCount / $totalOrders) * 100, 2) : 0,
                'amount_percentage' => $totalAmount > 0 ? round(($cancelledAmount / $totalAmount) * 100, 2) : 0
            ]
        ];
    }
}
