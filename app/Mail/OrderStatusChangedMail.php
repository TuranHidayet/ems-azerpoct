<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Order $order;
    public string $newStatus;

    public function __construct(Order $order, string $newStatus)
    {
        $this->order = $order;
        $this->newStatus = $newStatus;
    }

    public function build()
    {
        $message = "Salam {$this->order->user->name}, Sifarişiniz {$this->newStatus} mərhələsinə keçdi.";

        return $this->subject('Sifariş statusu dəyişdi')
            ->html("<p>$message</p>");
    }
}
