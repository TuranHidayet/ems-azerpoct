<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Models\ChatMessage;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Events\MessageSent;

class ChatMessageController extends Controller
{
    public function index(Request $request, int $orderId): JsonResponse
    {
        $user = Auth::user();

        $order = Order::findOrFail($orderId);

        $messages = ChatMessage::where('order_id', $order->id)
            ->orderBy('created_at', 'asc')
            ->get();

        Log::info('Sifariş üzrə chat mesajları əldə edildi', [
            'user_id' => $user->id,
            'order_id' => $order->id,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Mesajlar uğurla əldə edildi',
            'data' => [
                'order_id' => $order->id,
                'messages' => $messages,
            ],
        ]);
    }

    public function userChats(Request $request): JsonResponse
    {
        $user = Auth::user();
        $role = optional($user->role)->name;

        if ($role === 'courier') {
            $orders = Order::where('courier_id', $user->id)->pluck('id');
        } elseif ($role === 'dispatcher' || $role === 'admin') {
            $orders = Order::pluck('id');
        } else {
            Log::warning('İcazəsiz istifadəçi chat siyahısına daxil olmağa cəhd etdi', [
                'user_id' => $user->id,
                'role' => $role,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Bu əməliyyatı yerinə yetirməyə icazəniz yoxdur',
                'data' => null,
            ], 403);
        }

        $messages = ChatMessage::whereIn('order_id', $orders)
            ->orderBy('order_id')
            ->orderBy('created_at')
            ->get()
            ->groupBy('order_id');

        Log::info('İstifadəçiyə aid chatlar əldə edildi', [
            'user_id' => $user->id,
            'role' => $role,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçiyə aid bütün sifarişlərin chatları əldə edildi',
            'data' => $messages,
        ]);
    }

    public function store(StoreMessageRequest $request, int $orderId): JsonResponse
    {
        $user = Auth::user();

        if ((int) $orderId !== (int) $request->input('order_id')) {
            Log::warning('Order ID uyğunsuzluğu ilə mesaj göndərilməyə cəhd edildi', [
                'user_id' => $user->id,
                'url_order_id' => $orderId,
                'body_order_id' => $request->input('order_id'),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'URL-dəki sifariş ID-si ilə göndərilən məlumat uyğun gəlmir',
                'data' => null,
            ], 422);
        }

        $order = Order::with('courier')->findOrFail($orderId);

        if (!$order->courier) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bu sifariş üçün kuryer təyin edilməyib',
                'data' => null,
            ], 403);
        }

        $roleName = optional($user->role)->name;

        $isCourier = $roleName === 'courier';
        $isDispatcher = $roleName === 'dispatcher';
        $isAdmin = $roleName === 'admin';

        if (!$isCourier && !$isDispatcher && !$isAdmin) {
            Log::warning('İcazəsiz rol mesaj göndərməyə cəhd etdi', [
                'user_id' => $user->id,
                'role' => $roleName,
                'order_id' => $order->id,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Mesaj göndərmək üçün icazəniz yoxdur',
                'data' => null,
            ], 403);
        }

        if ($isCourier && $order->courier->id !== $user->id) {
            Log::warning('Kuryer başqa sifarişə mesaj göndərməyə cəhd etdi', [
                'user_id' => $user->id,
                'order_id' => $order->id,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Bu sifariş üzrə mesaj göndərməyə icazəniz yoxdur',
                'data' => null,
            ], 403);
        }

        $receiverId = $isCourier
            ? ($order->created_by ?? $order->user_id)
            : $order->courier->id;

        $message = ChatMessage::create([
            'order_id' => $order->id,
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'text' => $request->input('text'),
            'is_read' => false,
        ]);

        event(new MessageSent($message));

        Log::info('Chat mesajı göndərildi', [
            'order_id' => $order->id,
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'message_id' => $message->id,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Mesaj uğurla göndərildi',
            'data' => $message,
        ], 201);
    }
}
