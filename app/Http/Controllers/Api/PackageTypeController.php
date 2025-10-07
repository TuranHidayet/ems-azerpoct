<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePackageTypeRequest;
use App\Http\Requests\UpdatePackageTypeRequest;
use App\Models\PackageType;
use Illuminate\Support\Facades\Log;

class PackageTypeController extends Controller
{
    public function index()
    {
        $types = PackageType::all();

        Log::info('Paket növləri siyahısı alındı', ['count' => $types->count()]);

        return response()->json([
            'status' => true,
            'message' => 'Bütün paket növləri uğurla alındı',
            'data' => $types
        ]);
    }

    public function show(PackageType $packageType)
    {
        Log::info('Paket növü göstərildi', ['package_type_id' => $packageType->id]);

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla göstərildi',
            'data' => $packageType
        ]);
    }

    public function store(StorePackageTypeRequest $request)
    {
        $type = PackageType::create($request->validated());

        Log::info('Yeni paket növü yaradıldı', ['package_type' => $type]);

        event(new \App\Events\PackageTypeCreated($type));

        return response()->json([
            'status' => true,
            'message' => 'Yeni paket növü uğurla yaradıldı',
            'data' => $type
        ], 201);
    }

    public function update(UpdatePackageTypeRequest $request, PackageType $packageType)
    {
        $packageType->update($request->validated());

        Log::info('Paket növü yeniləndi', ['package_type' => $packageType]);

        event(new \App\Events\PackageTypeUpdated($packageType));

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla yeniləndi',
            'data' => $packageType
        ]);
    }

    public function destroy(PackageType $packageType)
    {
        $packageType->delete();

        Log::warning('Paket növü silindi', ['package_type_id' => $packageType->id]);

        event(new \App\Events\PackageTypeDeleted($packageType));

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla silindi',
            'data' => null
        ]);
    }
}
