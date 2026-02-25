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

    public function topCustomers(Request $request, OrderReportService $service)
    {
        $validated = $request->validate([
            'filter' => 'nullable|string|in:today,yesterday,week,month,3months,6months,year',
            'limit'  => 'nullable|integer|min:1|max:50'
        ]);

        $filter = $validated['filter'] ?? null;
        $limit  = $validated['limit'] ?? 10;

        $data = $service->topCustomers($limit, $filter);

        return response()->json([
            'status'  => true,
            'message' => 'Top müştərilər siyahısı',
            'data'    => $data
        ]);
    }

    public function operatorOrders(Request $request, OrderReportService $service)
    {
        $validated = $request->validate([
            'filter' => 'nullable|string|in:today,yesterday,week,month,3months,6months,year'
        ]);

        $filter = $validated['filter'] ?? null;

        $data = $service->operatorOrderCount($filter);

        return response()->json([
            'status'  => true,
            'message' => 'Operator / dispatcher üzrə sifariş sayı',
            'data'    => $data
        ]);
    }

    public function deliveryTypeReport(Request $request, OrderReportService $service)
    {
        $validated = $request->validate([
            'filter' => 'nullable|string|in:today,yesterday,week,month,3months,6months,year',
            'locale' => 'nullable|string|in:az,en,ru'
        ]);

        $filter = $validated['filter'] ?? null;
        $locale = $validated['locale'] ?? 'az';

        $data = $service->deliveryTypeDistribution($locale, $filter);

        return response()->json([
            'status'  => true,
            'message' => 'Xidmət növünə görə sifariş payı',
            'data'    => $data
        ]);
    }

    public function cancelledOrdersReport()
    {
        $data = app(\App\Services\Reports\OrderReportService::class)
            ->getCancelledOrdersReport();

        return response()->json([
            'status' => true,
            'message' => 'Ləğv edilmiş sifarişlər üzrə statistik',
            'data' => $data
        ]);
    }
}
