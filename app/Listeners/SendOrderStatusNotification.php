<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\OrderStatusLog;

class SendOrderStatusNotification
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
    public function handle(object $event): void
    {
        $order = $event->order;

         OrderStatusLog::create([
            'order_id'   => $order->id,
            'changed_by' => auth()->id() ?? null, 
            'old_status' => $event->oldStatus, 
            'new_status' => $event->newStatus,         
        ]);

        info("Bildiriş: Sifariş #{$order->id} statusu {$event->newStatus} oldu.");
    }
}
