<?php

use App\Models\Order;
use Illuminate\Support\Facades\Auth;

Broadcast::channel('chat.order.{orderId}', function ($user, $orderId) {
    $order = Order::find($orderId);

    if (!$order) {
        return false;
    }

    $role = optional($user->role)->name;

    if ($role === 'admin' || $role === 'dispatcher') {
        return true;
    }

    if ($role === 'courier' && $order->courier_id === $user->id) {
        return true;
    }

    return false;
});
