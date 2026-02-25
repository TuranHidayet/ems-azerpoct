<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vehicle\StoreVehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => true,
            'message' => 'Nəqliyyat vasitələrinin siyahısı',
            'data' => Vehicle::all()
        ]);
    }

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

    public function update(Request $request, $id)
    {
        $vehicle = Vehicle::find($id);

        if (!$vehicle) {
            return response()->json([
                'status' => false,
                'message' => 'Nəqliyyat vasitəsi tapılmadı.'
            ], 404);
        }

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $vehicle->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Nəqliyyat vasitəsi uğurla yeniləndi.',
            'data' => $vehicle
        ]);
    }

    public function destroy($id)
    {
        $vehicle = Vehicle::find($id);

        if (!$vehicle) {
            return response()->json([
                'status' => false,
                'message' => 'Nəqliyyat vasitəsi tapılmadı.'
            ], 404);
        }

        $vehicle->delete();

        return response()->json([
            'status' => true,
            'message' => 'Nəqliyyat vasitəsi uğurla silindi.'
        ], 200);
    }

}
