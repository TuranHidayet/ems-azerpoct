<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\RevenueReportService;
use Illuminate\Support\Facades\Log;

class RevenueReportController extends Controller
{
    public function index(RevenueReportService $service)
    {
        Log::info('Revenue report controller accessed');

        $data = $service->getRevenueStatistics();

        return response()->json([
            'status' => true,
            'message' => 'Revenue report successfully generated',
            'data' => $data
        ], 200);
    }
}
