<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FinancialInvoice;
use Illuminate\Support\Facades\Mail;
use App\Mail\OverdueInvoiceReminder;
use Illuminate\Support\Facades\Log;

class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';
    protected $description = 'Ödəniş müddəti keçmiş fakturaları avtomatik gecikmiş statusuna keçirir və mail göndərir';

    public function handle()
    {
        $overdueInvoices = FinancialInvoice::where('status', 'unpaid')
            ->whereDate('due_date', '<', now())
            ->get();

        if ($overdueInvoices->isEmpty()) {
            $this->info('Hazırda gecikmiş faktura yoxdur.');
            return;
        }

        foreach ($overdueInvoices as $invoice) {
            $invoice->update(['status' => 'overdue']);

            if ($invoice->client && $invoice->client->email) {
                try {
                    Mail::to($invoice->client->email)
                        ->send(new OverdueInvoiceReminder($invoice));

                    $this->info("Mail göndərildi: {$invoice->client->email}");
                    Log::info("Mail göndərildi: {$invoice->client->email}");
                } catch (\Exception $e) {
                    Log::error("Mail göndərilə bilmədi ({$invoice->client->email}): " . $e->getMessage());
                    $this->error("Mail göndərilə bilmədi: {$invoice->client->email}");
                }
            }
        }

        $this->info('✅ Bütün gecikmiş fakturalar üçün mail göndərildi.');
    }
}
