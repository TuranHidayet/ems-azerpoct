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
            'distance_km'      => 'required|numeric|min:0',
            'weight'           => 'required|numeric|min:0',
            'delivery_type_id' => 'required|exists:delivery_types,id',
            'package_type_id'  => 'required|exists:package_types,id'
        ]);

        // Request-i obyektə çeviririk
        $orderObj = (object) $request->all();

        // daxili hesablayan metod
        $result = $this->calculatePriceInternal($orderObj);

        if ($result['price'] == 0) {
            return response()->json([
                'status'  => false,
                'message' => $result['message'],
                'data'    => null
            ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Price calculated',
            'data'    => [
                'price'       => $result['price'],
                'zone'        => $result['zone_name'],
                'distance_km' => $request->distance_km
            ]
        ]);
    }

    public function calculatePriceInternal($order)
    {
        $zone = Zone::where('km_limit', '>=', $order->distance_km)
            ->orderBy('km_limit')
            ->first();

        if (!$zone) {
            $zone = Zone::orderBy('km_limit')->first();
        }

        if (!$zone) {
            return [
                'price'      => 0,
                'zone_id'    => null,
                'zone_name'  => null,
                'message'    => 'Zone tapılmadı'
            ];
        }

        Log::info('Zone found', ['zone_id' => $zone->id, 'zone_name' => $zone->name]);

        $tariff = Tariff::where('zone_id', $zone->id)
            ->where('delivery_type_id', $order->delivery_type_id)
            ->where('package_type_id', $order->package_type_id)
            ->where('weight_min', '<=', $order->weight)
            ->where('weight_max', '>=', $order->weight)
            ->first();

        Log::info('Tariff search', [
            'zone_id' => $zone->id,
            'delivery_type_id' => $order->delivery_type_id,
            'package_type_id' => $order->package_type_id,
            'weight' => $order->weight,
            'found' => $tariff ? 'yes' : 'no'
        ]);

        if (!$tariff) {
            return [
                'price'      => 0,
                'zone_id'    => $zone->id,
                'zone_name'  => $zone->name,
                'message'    => 'Tarif tapılmadı - Zone: ' . $zone->name . ', DeliveryType: ' . $order->delivery_type_id . ', PackageType: ' . $order->package_type_id
            ];
        }

        return [
            'price'      => $tariff->base_price,
            'zone_id'    => $zone->id,
            'zone_name'  => $zone->name
        ];
    }
}
