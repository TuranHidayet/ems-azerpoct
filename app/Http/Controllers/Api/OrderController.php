<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use Illuminate\Http\Request;
use App\Events\OrderCreated;
use App\Events\OrderStatusChanged;
use App\Models\OrderStatus;

class OrderController extends Controller
{
    public function index()
    {
        return response()->json(Order::with('status')->latest()->get());
    }

    public function show($id)
    {
        $order = Order::with('status')->findOrFail($id);
        return response()->json($order);
    }

    public function store(StoreOrderRequest $request)
    {
        $data = $request->validated();

        // Default status
        $status = OrderStatus::where('key', 'new')->firstOrFail();
        $data['status_id'] = $status->id;

        // Source və created_by
        $data['source'] = $request->header('X-Order-Source') ?? 'mobile_app';
        $data['created_by'] = auth()->id();

        // Order yaradılır
        $order = Order::create($data);

        // Əlavə xidmətlər (pivot)
        if ($request->has('extra_services')) {
            $order->extraServices()->sync($request->extra_services);
        }

        // Event atılır
        event(new OrderCreated($order));

        info("Yeni sifariş yaradıldı: #{$order->id}, mənbə: {$order->source}");

        return response()->json([
            'message' => 'Sifariş uğurla yaradıldı',
            'data' => $order->load(['status', 'extraServices']),
        ], 201);
    }



    public function update(UpdateOrderRequest $request, $id)
    {
        $order = Order::findOrFail($id);

        $validated = $request->validated();

        $order->update($validated);

        if ($request->has('extra_services')) {
            $order->extraServices()->sync($request->extra_services);
        }

        return response()->json($order->load(['status', 'extraServices']));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $oldStatus = $order->status?->key;

        $validated = $request->validate([
            'status_key' => 'required|string|exists:order_statuses,key'
        ]);

        $newStatus = OrderStatus::where('key', $validated['status_key'])->firstOrFail();

        $order->status_id = $newStatus->id;
        $order->save();

        event(new OrderStatusChanged($order, $oldStatus, $newStatus->key));

        return response()->json([
            'message' => "Order #{$order->id} statusu {$oldStatus} → {$newStatus->key} oldu.",
            'data' => $order->load('status')
        ]);
    }


    public function destroy($id)
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return response()->json(['message' => 'Sifariş silindi']);
    }
}
