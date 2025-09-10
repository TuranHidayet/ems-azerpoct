<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeliveryType;
use App\Http\Requests\StoreDeliveryTypeRequest;
use App\Http\Requests\UpdateDeliveryTypeRequest;


class DeliveryTypeController extends Controller
{
    public function index()
    {
        $data = DeliveryType::where('is_active', true)->get();
        return response()->json($data);
    }

    public function show(DeliveryType $deliveryType)
    {
        return response()->json($deliveryType);
    }

    public function store(StoreDeliveryTypeRequest $request)
    {
        $deliveryType = DeliveryType::create($request->validated());

        info("DeliveryType yaradıldı: {$deliveryType->name}");

        return response()->json([
            'message' => 'Delivery type uğurla yaradıldı',
            'data'    => $deliveryType,
        ], 201);
    }

    public function update(UpdateDeliveryTypeRequest $request, DeliveryType $deliveryType)
    {
        $deliveryType->update($request->validated());

        info("DeliveryType yeniləndi: {$deliveryType->name}");

        return response()->json([
            'message' => 'Delivery type uğurla yeniləndi',
            'data'    => $deliveryType,
        ]);
    }

    public function destroy(DeliveryType $deliveryType)
    {
        $deliveryType->delete();

        info("DeliveryType silindi: {$deliveryType->name}");

        return response()->json([
            'message' => 'Delivery type uğurla silindi'
        ]);
    }
}
