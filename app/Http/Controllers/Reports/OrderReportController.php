<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\OrderReportService;
use Illuminate\Support\Facades\Log;

class OrderReportController extends Controller
{
    public function index(OrderReportService $service)
    {
        Log::info('Order report ctrl');

        $data = $service->getOrderStatistics();

        return response()->json([
            'status' => true,
            'message' => 'Order report successfully generated',
            'data' => $data
        ], 200);
    }

    public function paymentMethodReport(OrderReportService $reportService)
    {
        $data = $reportService->paymentMethodStatistics();

        return response()->json([
            'status' => true,
            'message' => 'Ödəniş metodları üzrə statistik',
            'data' => $data
        ]);
    }

}
