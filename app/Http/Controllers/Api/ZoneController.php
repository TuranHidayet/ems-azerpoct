<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Zone\ZoneStoreRequest;
use App\Http\Requests\Zone\ZoneUpdateRequest;
use App\Models\Zone;
use Illuminate\Support\Facades\Log;

class ZoneController extends Controller
{
    public function index()
    {
        $data = Zone::orderBy('id', 'ASC')->get();
        Log::info('Zones listed');

        return response()->json([
            'status' => true,
            'message' => 'Zonlar uğurla gətirildi',
            'data' => $data,
        ]);
    }

    public function store(ZoneStoreRequest $request)
    {
        $zone = Zone::create($request->validated());
        Log::info('Zone created', ['id' => $zone->id]);

        return response()->json([
            'status' => true,
            'message' => 'Zona uğurla yaradıldı',
            'data' => $zone,
        ], 201);
    }

    public function show(Zone $zone)
    {
        Log::info('Zone viewed', ['id' => $zone->id]);

        return response()->json([
            'status' => true,
            'message' => 'Zona məlumatları',
            'data' => $zone,
        ]);
    }

    public function update(ZoneUpdateRequest $request, Zone $zone)
    {
        $zone->update($request->validated());
        Log::info('Zone updated', ['id' => $zone->id]);

        return response()->json([
            'status' => true,
            'message' => 'Zona uğurla yeniləndi',
            'data' => $zone,
        ]);
    }

    public function destroy(Zone $zone)
    {
        $zone->delete();
        Log::info('Zone deleted', ['id' => $zone->id]);

        return response()->json([
            'status' => true,
            'message' => 'Zona uğurla silindi',
        ]);
    }
}
