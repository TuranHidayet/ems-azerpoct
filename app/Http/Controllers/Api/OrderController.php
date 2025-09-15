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
use App\Models\OrderSource;
use App\Http\Requests\UpdateDeliveryRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;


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

        // Source avtomatik təyini
        if (request()->routeIs('admin.*')) {
            $sourceName = 'dashboard';
        } elseif ($request->isFromExcel ?? false) {
            $sourceName = 'excel';
        } elseif ($request->isFromApi ?? false) {
            $sourceName = 'api';
        } else {
            $sourceName = 'mobile_app';
        }

        $sourceId = OrderSource::where('name', $sourceName)->value('id');
        $data['source_id'] = $sourceId;

        // Kim yaradıb (auth varsa)
        $data['created_by'] = auth()->id();

        // Yeni nullable sahələr artıq migrations-da əlavə olunub
        // Onlar requestdə olmasa null olacaq

        // Order yaradılır
        $order = Order::create($data);

        // Əlavə xidmətlər (pivot)
        if ($request->has('extra_services')) {
            $order->extraServices()->sync($request->extra_services);
        }

        // Event atılır
        event(new OrderCreated($order));

        // Log
        info("Yeni sifariş yaradıldı: #{$order->id}, mənbə: {$order->source->name}");

        return response()->json([
            'message' => 'Sifariş uğurla yaradıldı',
            'data' => $order->load(['status', 'source', 'extraServices']),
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

   public function updateDelivery(UpdateDeliveryRequest $request, $id)
{
    $order = Order::findOrFail($id);

    $validated = $request->validated();

    // Invoice image varsa base64-dən fayla çevir
    if (!empty($validated['invoice_image'])) {
        $imageData = $validated['invoice_image'];
        $image = base64_decode($imageData);
        $fileName = 'invoice_' . time() . '.png';
        Storage::disk('public')->put('invoices/' . $fileName, $image);
        $validated['invoice_image'] = 'invoices/' . $fileName;
    }

    // Courier roluna malik olduğunu yoxla
    if (!empty($validated['courier_id'])) {
        $courier = User::where('id', $validated['courier_id'])
                       ->whereHas('roles', function($q) {
                           $q->where('name', 'courier');
                       })->firstOrFail();

        $validated['courier_id'] = $courier->id;
    }

    $order->update($validated);

    info("Sifariş #{$order->id} çatdırılma məlumatları yeniləndi", $validated);

    return response()->json([
        'message' => 'Çatdırılma məlumatları uğurla yeniləndi',
        'status' => 'success',
        'data' => $order->fresh(),
    ]);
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
