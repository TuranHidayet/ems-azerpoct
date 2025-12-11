<?php

namespace App\Services\Reports;

use App\Models\Order;
use Illuminate\Support\Facades\Log;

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
}
