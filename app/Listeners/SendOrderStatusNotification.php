<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Services\NotificationService;
use App\Models\OrderStatusLog;

class SendOrderStatusNotification
{
    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order;

        OrderStatusLog::create([
            'order_id'   => $order->id,
            'old_status' => $event->oldStatus,
            'new_status' => $event->newStatus,
            'changed_by' => auth()->id(),
        ]);

        $user = $order->user;

        app(\App\Services\FirebaseService::class)->sendToUser(
            $user,
            'Sifariş statusu dəyişdi',
            "Sifarişinizin yeni statusu: {$event->newStatus}",
            [
                'order_id'   => $order->id,
                'old_status' => $event->oldStatus,
                'new_status' => $event->newStatus,
            ]
        );

        info("Bildiriş: Order #{$order->id} status {$event->newStatus} oldu.");
    }
}
