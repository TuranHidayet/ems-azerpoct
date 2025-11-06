<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleRequest;
use App\Models\Vehicle;

class VehicleController extends Controller
{
    public function store(StoreVehicleRequest $request)
    {
        $vehicle = Vehicle::create([
            'name' => $request->name,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Nəqliyyat vasitəsi uğurla yaradıldı.',
            'data' => $vehicle
        ], 201);
    }

    public function index()
    {
        return response()->json([
            'status' => true,
            'message' => 'Nəqliyyat vasitələrinin siyahısı',
            'data' => Vehicle::all()
        ]);
    }
}
