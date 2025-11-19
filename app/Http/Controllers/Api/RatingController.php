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

        $completedStatus = OrderStatus::where('key', 'completed')->first()->id;

        $order = Order::where('id', $request->order_id)
            ->where('status_id', $completedStatus)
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
        $average = Rating::where('to_user_id', $id)->avg('rating');

        return response()->json([
            'avg_rating' => round($average ?? 0, 2),
            'reviews' => Rating::where('to_user_id', $id)->latest()->get()
        ]);
    }
}
