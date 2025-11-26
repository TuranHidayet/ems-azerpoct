<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\Log;

class InvoiceReportService
{
    /**
     * Hesab-faktura üzrə ödənişlərin icra vəziyyəti
     *
     * Statuslara görə:
     * - paid (ödənilib)
     * - pending (gözləmədə)
     */
    public function getInvoicePaymentStatus()
    {
        Log::info('Financial invoice report request received.');

        $invoices = \App\Models\FinancialInvoice::all();

        $totalAmount = $invoices->sum('total_with_vat');
        $totalInvoices = $invoices->count();

        // Paid
        $paidInvoices = $invoices->filter(fn($invoice) => $invoice->status === 'paid');
        $paidAmount = $paidInvoices->sum('total_with_vat');
        $paidCount = $paidInvoices->count();

        // Pending
        $pendingInvoices = $invoices->filter(fn($invoice) => $invoice->status !== 'paid');
        $pendingAmount = $pendingInvoices->sum('total_with_vat');
        $pendingCount = $pendingInvoices->count();

        // Faizlər
        $paidAmountPercentage = $totalAmount > 0 ? round(($paidAmount / $totalAmount) * 100, 2) : 0;
        $pendingAmountPercentage = $totalAmount > 0 ? round(($pendingAmount / $totalAmount) * 100, 2) : 0;

        $paidCountPercentage = $totalInvoices > 0 ? round(($paidCount / $totalInvoices) * 100, 2) : 0;
        $pendingCountPercentage = $totalInvoices > 0 ? round(($pendingCount / $totalInvoices) * 100, 2) : 0;

        Log::info('Financial invoice statistics calculated', [
            'total_amount' => $totalAmount,
            'total_invoices' => $totalInvoices,
            'paid_amount' => $paidAmount,
            'paid_count' => $paidCount,
            'pending_amount' => $pendingAmount,
            'pending_count' => $pendingCount,
        ]);

        return [
            'total_amount' => $totalAmount,
            'total_invoices' => $totalInvoices,
            'paid' => [
                'count' => $paidCount,
                'percentage' => $paidCountPercentage,
                'amount' => $paidAmount,
                'amount_percentage' => $paidAmountPercentage
            ],
            'pending' => [
                'count' => $pendingCount,
                'percentage' => $pendingCountPercentage,
                'amount' => $pendingAmount,
                'amount_percentage' => $pendingAmountPercentage
            ]
        ];
    }


}
