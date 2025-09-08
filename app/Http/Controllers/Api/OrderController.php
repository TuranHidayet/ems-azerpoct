<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Http\Requests\StoreOrderRequest;
use Illuminate\Http\Request;
use App\Events\OrderCreated;
use App\Events\OrderStatusChanged;
use App\Enums\OrderStatus;

class OrderController extends Controller
{
    public function index()
    {
        return response()->json(Order::latest()->get());
    }

    public function show($id)
    {
        $order = Order::findOrFail($id);
        return response()->json($order);
    }

    // Burada artıq StoreOrderRequest istifadə olunur
    public function store(StoreOrderRequest $request)
    {
        $order = Order::create($request->validated());
        event(new OrderCreated($order));

        return response()->json([
            'message' => 'Sifariş uğurla yaradıldı',
            'order' => $order
        ], 201);
    }

public function updateStatus(Request $request, Order $order)
{
    $oldStatus = $order->status;

    try {
        // Enum yarada bilərmi yoxla
        $newStatus = OrderStatus::from($request->status);
        
        $order->status = $newStatus;
        $order->save();

        event(new OrderStatusChanged($order));

        return response()->json([
            'message' => "Order #{$order->id} statusu {$oldStatus?->value} → {$newStatus->value} oldu.",
            'order' => $order
        ]);
        
    } catch (\ValueError $e) {
        return response()->json([
            'error' => 'Yanlış status dəyəri: ' . $request->status
        ], 400);
    }
}

    public function update(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|string|max:50',
            'is_paid' => 'sometimes|boolean',
            'price' => 'sometimes|numeric|min:0',
            'instructions' => 'sometimes|string|max:500',
            'extra_services' => 'sometimes|array',
        ]);

        $order->update($validated);

        return response()->json($order);
    }

    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return response()->json(['message' => 'Sifariş silindi']);
    }
}
