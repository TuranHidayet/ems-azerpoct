<?php

namespace App\Services\Reports;

use App\Models\FinancialInvoice;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InvoiceReportService
{
    public function getInvoicePaymentStatus()
    {
        $today = Carbon::today();

        $totalInvoices = FinancialInvoice::count();
        $totalAmount = FinancialInvoice::sum('total_with_vat');

        $paidInvoices = FinancialInvoice::where('status', 'paid')
            ->select(DB::raw('COUNT(*) as count'), DB::raw('SUM(total_with_vat) as amount'))
            ->first();

        $pendingInvoices = FinancialInvoice::where('status', '!=', 'paid')
            ->where('due_date', '>=', $today)
            ->select(DB::raw('COUNT(*) as count'), DB::raw('SUM(total_with_vat) as amount'))
            ->first();

        $overdueInvoices = FinancialInvoice::where('status', '!=', 'paid')
            ->where('due_date', '<', $today)
            ->select(DB::raw('COUNT(*) as count'), DB::raw('SUM(total_with_vat) as amount'))
            ->first();

        $paidCount = $paidInvoices->count ?? 0;
        $paidAmount = $paidInvoices->amount ?? 0;

        $pendingCount = $pendingInvoices->count ?? 0;
        $pendingAmount = $pendingInvoices->amount ?? 0;

        $overdueCount = $overdueInvoices->count ?? 0;
        $overdueAmount = $overdueInvoices->amount ?? 0;

        return [
            'total_invoices' => $totalInvoices,
            'total_amount' => $totalAmount,
            'paid' => [
                'count' => $paidCount,
                'amount' => $paidAmount,
                'count_percentage' => $totalInvoices > 0 ? round(($paidCount / $totalInvoices) * 100, 2) : 0,
                'amount_percentage' => $totalAmount > 0 ? round(($paidAmount / $totalAmount) * 100, 2) : 0
            ],
            'pending' => [
                'count' => $pendingCount,
                'amount' => $pendingAmount,
                'count_percentage' => $totalInvoices > 0 ? round(($pendingCount / $totalInvoices) * 100, 2) : 0,
                'amount_percentage' => $totalAmount > 0 ? round(($pendingAmount / $totalAmount) * 100, 2) : 0
            ],
            'overdue' => [
                'count' => $overdueCount,
                'amount' => $overdueAmount,
                'count_percentage' => $totalInvoices > 0 ? round(($overdueCount / $totalInvoices) * 100, 2) : 0,
                'amount_percentage' => $totalAmount > 0 ? round(($overdueAmount / $totalAmount) * 100, 2) : 0
            ]
        ];
    }
}
