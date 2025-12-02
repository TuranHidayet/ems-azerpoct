<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Models\ChatMessage;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatMessageController extends Controller
{
    /**
     * Hər sifariş üçün bütün chat mesajlarını qaytarır.
     */
    public function index(Request $request, int $orderId): JsonResponse
    {
        $user = Auth::user();

        $order = Order::findOrFail($orderId);

        $messages = ChatMessage::where('order_id', $order->id)
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'status'  => true,
            'message' => 'Mesajlar uğurla əldə edildi.',
            'data'    => [
                'order_id' => $order->id,
                'messages' => $messages,
            ],
        ], 200);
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
            return response()->json([
                'status'  => false,
                'message' => 'Bu əməliyyatı yerinə yetirməyə icazəniz yoxdur.',
                'data'    => null,
            ], 403);
        }

        $messages = ChatMessage::whereIn('order_id', $orders)
            ->orderBy('order_id')
            ->orderBy('created_at')
            ->get()
            ->groupBy('order_id');

        return response()->json([
            'status'  => true,
            'message' => 'İstifadəçiyə aid bütün sifarişlərin chatları əldə edildi.',
            'data'    => $messages,
        ], 200);
    }


    public function store(StoreMessageRequest $request, int $orderId): JsonResponse
    {
        $user = Auth::user();

        if ((int)$orderId !== (int)$request->input('order_id')) {
            return response()->json([
                'status'  => false,
                'message' => 'URL-dəki order ID ilə request body-dəki order ID uyğun gəlmir.',
                'data'    => null,
            ], 422);
        }

        $order = Order::with('courier')->findOrFail($orderId);

        if (!$order->courier) {
            return response()->json([
                'status'  => false,
                'message' => 'Bu sifarişə hələ kuryer təyin olunmayıb, mesaj göndərmək mümkün deyil.',
                'data'    => null,
            ], 403);
        }

        $roleName = optional($user->role)->name;

        $isCourier    = $roleName === 'courier';
        $isDispatcher = $roleName === 'dispatcher';
        $isAdmin      = $roleName === 'admin';

        if (!$isCourier && !$isDispatcher && !$isAdmin) {
            return response()->json([
                'status'  => false,
                'message' => 'Yalnız kuryer və dispetçer mesaj göndərə bilər.',
                'data'    => null,
            ], 403);
        }

        if ($isCourier && $order->courier->id !== $user->id) {
            return response()->json([
                'status'  => false,
                'message' => 'Bu sifariş üzrə mesaj göndərməyə icazəniz yoxdur.',
                'data'    => null,
            ], 403);
        }

        if ($isCourier) {
            $receiverId = $order->created_by ?? $order->user_id;
        } else {
            $receiverId = $order->courier->id;
        }

        $message = ChatMessage::create([
            'order_id'    => $order->id,
            'sender_id'   => $user->id,
            'receiver_id' => $receiverId,
            'text'        => $request->input('text'),
            'is_read'     => false,
        ]);


        return response()->json([
            'status'  => true,
            'message' => 'Mesaj uğurla göndərildi.',
            'data'    => $message,
        ], 201);
    }
}
