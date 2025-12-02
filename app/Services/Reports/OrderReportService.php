<?php

namespace App\Services\Reports;

use App\Models\Order;
use Illuminate\Support\Facades\Log;

class OrderReportService
{
    public function getOrderStatistics()
    {
        Log::info('Order report request');

        $totalOrders = Order::count();

        $completedOnTime = Order::whereHas('status', function ($q) {
            $q->where('key', 'delivered');
        })
            ->whereRaw("STR_TO_DATE(CONCAT(delivery_date, ' ', delivery_time), '%Y-%m-%d %H:%i:%s') <= expected_delivery_time")
            ->count();

        $delayed = Order::whereHas('status', function ($q) {
            $q->where('key', 'delivered');
        })
            ->whereRaw("STR_TO_DATE(CONCAT(delivery_date, ' ', delivery_time), '%Y-%m-%d %H:%i:%s') > expected_delivery_time")
            ->where('is_deleted', 0)
            ->count();

        $cancelled = Order::whereHas('status', function ($q) {
            $q->where('key', 'cancelled');
        })
            ->count();

        $active = Order::whereHas('status', function ($q) {
            $q->whereIn('key', ['accepted', 'assigned', 'in_delivery']);
        })
            ->count();

        Log::info("Order status report", [
            'total' => $totalOrders,
            'completedOnTime' => $completedOnTime,
            'delayed' => $delayed,
            'cancelled' => $cancelled,
            'active' => $active
        ]);

        return [
            'totalOrders' => $totalOrders,
            'completedOnTime' => $completedOnTime,
            'delayed' => $delayed,
            'cancelled' => $cancelled,
            'active' => $active
        ];
    }

    public function paymentMethodStatistics()
    {
        $totalOrders = Order::where('is_deleted', 0)->count();

        $methods = Order::with('paymentMethod')->get()
            ->groupBy(fn($order) => $order->paymentMethod->name ?? 'Unknown');

        $data = [];
        foreach ($methods as $name => $orders) {
            $count = count($orders);
            $data[$name] = [
                'count' => $count,
                'percentage' => $totalOrders > 0 ? round(($count / $totalOrders) * 100, 2) : 0
            ];
        }

        return [
            'total_orders' => $totalOrders,
            'methods' => $data
        ];
    }

}
