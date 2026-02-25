<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\InvoiceReportService;

class InvoiceReportController extends Controller
{
    protected $reportService;

    public function __construct(InvoiceReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    public function invoicePaymentStatus()
    {
        $data = $this->reportService->getInvoicePaymentStatus();

        return response()->json([
            'status' => true,
            'message' => 'Hesab-faktura üzrə ödənişlərin icra vəziyyəti və gecikənlər',
            'data' => $data
        ]);
    }
}
