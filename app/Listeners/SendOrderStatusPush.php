<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Services\PushNotificationService;
use Illuminate\Support\Facades\Log;

class SendOrderStatusPush
{
    public function handle(OrderStatusChanged $event): void
    {
        Log::info('OrderStatusChanged event received', [
            'order_id' => $event->order->id,
            'old_status' => $event->oldStatus,
            'new_status' => $event->newStatus,
        ]);

        $order = $event->order;

        if (!$order || !$order->user_id) {
            Log::warning('Order has no user, push skipped', [
                'order_id' => $order?->id,
            ]);
            return;
        }

        app(PushNotificationService::class)->sendToUser(
            $order->user_id,
            'Sifariş statusu dəyişdi',
            "Sifarişiniz {$event->newStatus} mərhələsinə keçdi",
            [
                'order_id' => $order->id,
                'status'   => $event->newStatus,
            ]
        );
    }
}
