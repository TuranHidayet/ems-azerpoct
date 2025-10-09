<?php

namespace App\Mail;

use App\Models\FinancialInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OverdueInvoiceReminder extends Mailable
{
    use Queueable, SerializesModels;

    public $invoice;

    /**
     * Yeni mailable nümunəsi yaradılır.
     */
    public function __construct(FinancialInvoice $invoice)
    {
        $this->invoice = $invoice;
    }

    /**
     * Mesajın qurulması.
     */
    public function build()
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
                    ->subject('Gecikmiş ödəniş üçün xatırlatma')
                    ->markdown('emails.overdue_invoice')
                    ->with([
                        'invoice' => $this->invoice,
                    ]);
    }
}
