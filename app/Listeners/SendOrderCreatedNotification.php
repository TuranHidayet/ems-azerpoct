<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendOrderCreatedNotification
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(OrderCreated $event): void
    {
        $order = $event->order;

        // Log yazmaq üçün
        info("Bildiriş: Order #{$order->id} yaradıldı.");

        // Burada push notification, SMS və ya email göndərə bilərsən
        // Məsələn:
        // Notification::send($order->user, new OrderCreatedNotification($order));
    }
}
