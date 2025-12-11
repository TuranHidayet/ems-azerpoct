<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\OrderReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OrderReportController extends Controller
{
    public function index(Request $request, OrderReportService $service)
    {
        Log::info('Order report ctrl');

        $validated = $request->validate([
            'filter' => 'nullable|string|in:today,yesterday,week,month,3months,6months,year'
        ]);

        $filter = $validated['filter'] ?? null;

        Log::info('Filter value: ' . ($filter ?? 'NULL'));

        $data = $service->getOrderStatistics($filter);

        return response()->json([
            'status' => true,
            'message' => 'Order report successfully generated',
            'data' => $data
        ], 200);
    }

    public function paymentMethodReport(Request $request, OrderReportService $reportService)
    {
        $filter = $request->query('filter');

        $data = $reportService->paymentMethodStatistics($filter);

        return response()->json([
            'status' => true,
            'message' => 'Ödəniş metodları üzrə statistika',
            'data' => $data
        ], 200);
    }
}
