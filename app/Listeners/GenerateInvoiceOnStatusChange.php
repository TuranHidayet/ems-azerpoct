<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Models\Invoice;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class GenerateInvoiceOnStatusChange
{
    /**
     * Handle the event.
     */
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order;

        if ($event->newStatus === 'assigned') {

            if ($order->invoice) {
                Log::info("Sifariş #{$order->id} üçün qaimə artıq mövcuddur.");
                return;
            }

            $date = date('Ymd');
            $lastInvoice = Invoice::whereDate('created_at', now()->toDateString())->latest('id')->first();
            $nextNumber = $lastInvoice ? $lastInvoice->id + 1 : 1;
            $invoiceNumber = 'EMS-' . $date . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            do {
                $barcode = str_pad(rand(0, 999999999999), 12, '0', STR_PAD_LEFT);
            } while (Invoice::where('barcode', $barcode)->exists());

            $invoice = Invoice::create([
                'order_id' => $order->id,
                'invoice_number' => $invoiceNumber,
                'barcode' => $barcode,
                'is_processed' => false,
            ]);

            Log::info("Avtomatik qaimə yaradıldı: {$invoiceNumber} | Barcode: {$barcode}");
        }
    }
}
