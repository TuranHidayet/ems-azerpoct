<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FinancialInvoice;
use Illuminate\Support\Facades\Log;

class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';
    protected $description = 'Ödəniş müddəti keçmiş fakturaları avtomatik gecikmiş statusuna keçirir';

    public function handle()
    {
        $count = FinancialInvoice::where('status', 'unpaid')
            ->whereDate('due_date', '<', now())
            ->update(['status' => 'overdue']);

        Log::info("Gecikmiş fakturalar yeniləndi: {$count}");
        $this->info("Gecikmiş fakturalar yeniləndi: {$count}");
    }
}
