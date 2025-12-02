<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderStatus;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Rating;
use App\Models\Order;


class RatingController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'to_user_id' => 'required|exists:users,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        $user = auth()->user();

        $completedStatusId = OrderStatus::where('key', 'delivered')->value('id');

        if (!$completedStatusId) {
            return response()->json([
                'message' => 'Reytinq vermək üçün sifarişin əvvəlcə tamamlanmış statusuna keçməsi tələb olunur.'
            ], 400);
        }

        $order = Order::where('id', $request->order_id)
            ->where('status_id', $completedStatusId)
            ->first();

        if (!$order || ($order->user_id != $user->id && $order->courier_id != $user->id)) {
            return response()->json(['message' => 'Bu sifariş üzrə reytinq vermə icazəniz yoxdur'], 403);
        }

        $alreadyRated = Rating::where('order_id', $request->order_id)
            ->where('from_user_id', $user->id)
            ->exists();

        if ($alreadyRated) {
            return response()->json(['message' => 'Bu sifariş üçün artıq reytinq vermisiniz'], 400);
        }

        $rating = Rating::create([
            'order_id' => $request->order_id,
            'from_user_id' => $user->id,
            'to_user_id' => $request->to_user_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        $ratedUser = User::find($request->to_user_id);

        $newAvg = (($ratedUser->rating_avg * $ratedUser->rating_count) + $request->rating) / ($ratedUser->rating_count + 1);

        $ratedUser->rating_avg = $newAvg;
        $ratedUser->rating_count = $ratedUser->rating_count + 1;
        $ratedUser->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Reytinq əlavə olundu',
            'data' => $rating
        ]);
    }

    public function userRating($id)
    {
        $ratings = Rating::with([
            'fromUser:id,name',
            'toUser:id,name',
            'order:id,company_name,sender_name'
        ])
            ->where('to_user_id', $id)
            ->latest()
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'order_id' => $item->order_id,
                    'order_name' => $item->order?->display_name,
                    'from_user' => [
                        'id' => $item->fromUser?->id,
                        'name' => $item->fromUser?->name,
                    ],
                    'to_user' => [
                        'id' => $item->toUser?->id,
                        'name' => $item->toUser?->name,
                    ],
                    'rating' => $item->rating,
                    'comment' => $item->comment,
                    'created_at' => $item->created_at,
                ];
            });

        $average = Rating::where('to_user_id', $id)->avg('rating');

        return response()->json([
            'avg_rating' => round($average ?? 0, 2),
            'reviews' => $ratings
        ]);
    }
}
