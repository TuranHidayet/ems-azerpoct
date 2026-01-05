<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderStatusChangedMail;

class SendOrderStatusMail
{
    public function handle(OrderStatusChanged $event): void
    {
        $user = $event->order->user;

        if (!$user || !$user->email) {
            return;
        }

        Mail::to($user->email)->send(
            new OrderStatusChangedMail($event->order, $event->newStatus)
        );
    }
}
