<?php

namespace App\Listeners;

use App\Events\OrderStatusChanged;
use App\Models\OrderStatusLog;

class LogOrderStatusChange
{
    public function handle(OrderStatusChanged $event): void
    {
        OrderStatusLog::create([
            'order_id'   => $event->order->id,
            'changed_by' => auth()->id(),
            'old_status' => $event->oldStatus,
            'new_status' => $event->newStatus,
        ]);
    }
}
