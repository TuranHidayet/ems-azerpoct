<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tariff;
use App\Models\Zone;
use Illuminate\Support\Facades\Log;

class TariffController extends Controller
{
    public function index()
    {
        $tariffs = Tariff::with('zone')->get();

        Log::info('Tariffs listed', ['count' => $tariffs->count()]);

        return response()->json([
            'status' => true,
            'message' => 'Tariffs retrieved',
            'data' => $tariffs
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'zone_id' => 'required|exists:zones,id',
            'name' => 'required|string|max:255',
            'delivery_type_id' => 'required|exists:delivery_types,id',
            'package_type_id' => 'required|exists:package_types,id',
            'weight_min' => 'required|numeric|min:0',
            'weight_max' => 'required|numeric|min:0',
            'base_price' => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean'
        ]);

        $tariff = Tariff::create($request->all());

        Log::info('Tariff created', ['id' => $tariff->id]);

        return response()->json([
            'status' => true,
            'message' => 'Tariff created',
            'data' => $tariff
        ]);
    }

    public function show($id)
    {
        $tariff = Tariff::with('zone')->find($id);

        if (!$tariff) {
            Log::warning('Tariff not found', ['id' => $id]);
            return response()->json(['status' => false, 'message' => 'Not found']);
        }

        return response()->json([
            'status' => true,
            'message' => 'Tariff retrieved',
            'data' => $tariff
        ]);
    }

    public function update(Request $request, $id)
    {
        $tariff = Tariff::find($id);

        if (!$tariff) {
            Log::warning('Tariff not found update', ['id' => $id]);
            return response()->json(['status' => false, 'message' => 'Not found']);
        }

        $request->validate([
            'zone_id' => 'sometimes|exists:zones,id',
            'name' => 'sometimes|string|max:255',
            'delivery_type_id' => 'sometimes|exists:delivery_types,id',
            'package_type_id' => 'sometimes|exists:package_types,id',
            'weight_min' => 'nullable|numeric',
            'weight_max' => 'nullable|numeric',
            'base_price' => 'nullable|numeric',
            'is_active' => 'nullable|boolean'
        ]);

        $tariff->update($request->all());

        Log::info('Tariff updated', ['id' => $tariff->id]);

        return response()->json([
            'status' => true,
            'message' => 'Tariff updated',
            'data' => $tariff
        ]);
    }

    public function destroy($id)
    {
        $tariff = Tariff::find($id);

        if (!$tariff) {
            Log::warning('Tariff delete not found', ['id' => $id]);
            return response()->json(['status' => false, 'message' => 'Not found']);
        }

        $tariff->delete();

        Log::info('Tariff deleted', ['id' => $id]);

        return response()->json([
            'status' => true,
            'message' => 'Tariff deleted'
        ]);
    }

    public function calculatePrice(Request $request)
    {
        $request->validate([
            'distance_km' => 'required|numeric|min:0',
            'weight' => 'required|numeric|min:0',
            'delivery_type_id' => 'required|exists:delivery_types,id',
            'package_type_id' => 'required|exists:package_types,id'
        ]);

        // find zone by distance
        $zone = Zone::where('km_limit', '>=', $request->distance_km)
            ->orderBy('km_limit')
            ->first();

        if (!$zone) {
            Log::warning('Zone not found', ['distance' => $request->distance_km]);
            return response()->json([
                'status' => false,
                'message' => 'No zone found for this distance',
                'data' => null
            ]);
        }

        // find tariff for that zone
        $tariff = Tariff::where('zone_id', $zone->id)
            ->where('delivery_type_id', $request->delivery_type_id)
            ->where('package_type_id', $request->package_type_id)
            ->where('weight_min', '<=', $request->weight)
            ->where('weight_max', '>=', $request->weight)
            ->first();

        if (!$tariff) {
            Log::warning('Tariff not found zone', [
                'zone' => $zone->id,
                'weight' => $request->weight
            ]);

            return response()->json([
                'status' => false,
                'message' => 'No tariff for selected parameters',
                'data' => null
            ]);
        }

        $price = $tariff->base_price;

        Log::info('Price calculated', [
            'price' => $price,
            'zone' => $zone->name,
            'distance' => $request->distance_km
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Price calculated',
            'data' => [
                'price' => $price,
                'zone' => $zone->name,
                'distance_km' => $request->distance_km
            ]
        ]);
    }

    public function calculatePriceInternal($order)
    {
        // find zone by distance
        $zone = Zone::where('km_limit', '>=', $order->distance_km)
            ->orderBy('km_limit')
            ->first();

        if (!$zone) {
            return [
                'price' => 0,
                'zone_name' => null,
                'message' => 'Zone tapılmadı'
            ];
        }

        // find tariff for that zone
        $tariff = Tariff::where('zone_id', $zone->id)
            ->where('delivery_type_id', $order->delivery_type_id)
            ->where('package_type_id', $order->package_type_id)
            ->where('weight_min', '<=', $order->weight)
            ->where('weight_max', '>=', $order->weight)
            ->first();

        if (!$tariff) {
            return [
                'price' => 0,
                'zone_name' => $zone->name,
                'message' => 'Tarif tapılmadı'
            ];
        }

        return [
            'price' => $tariff->base_price,
            'zone_name' => $zone->name
        ];
    }

}
