<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\OrderStatusLog;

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

        info("Bildiriş: Order #{$order->id} yaradıldı.");

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'new_status' => $order->status?->key, 
            'changed_by' => auth()->id(),
        ]);

        // Burada push notification, SMS və ya email göndərə bilərsən
        // Məsələn:
        // Notification::send($order->user, new OrderCreatedNotification($order));
    }
}
