<?php

namespace App\Services\Reports;

use App\Models\Order;
use App\Models\CourierPayment;
use Illuminate\Support\Facades\Log;

class RevenueReportService
{
    public function getRevenueStatistics()
    {
        Log::info('Revenue report request received.');

        $totalRevenue = Order::where('is_deleted', 0)->sum('price');

        $totalCost = CourierPayment::where('status', 1)->sum('amount');

        $profit = $totalRevenue - $totalCost;

        Log::info("Revenue calculated", [
            'revenue' => $totalRevenue,
            'cost' => $totalCost,
            'profit' => $profit
        ]);

        return [
            'totalRevenue' => $totalRevenue,
            'totalCost' => $totalCost,
            'profit' => $profit,
        ];
    }
}
