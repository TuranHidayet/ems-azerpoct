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
        return response()->json($types);
    }

    public function show(PackageType $packageType)
    {
        return response()->json($packageType);
    }

    public function store(StorePackageTypeRequest $request)
    {
        $type = PackageType::create($request->validated());

        Log::info('Package type created', ['package_type' => $type]);

        event(new \App\Events\PackageTypeCreated($type));

        return response()->json($type, 201);
    }

    public function update(UpdatePackageTypeRequest $request, PackageType $packageType)
    {
        $packageType->update($request->validated());

        Log::info('Package type updated', ['package_type' => $packageType]);

        event(new \App\Events\PackageTypeUpdated($packageType));

        return response()->json($packageType);
    }

    public function destroy(PackageType $packageType)
    {
        $packageType->delete();

        Log::warning('Package type deleted', ['package_type_id' => $packageType->id]);

        event(new \App\Events\PackageTypeDeleted($packageType));

        return response()->json(['message' => 'Package type deleted successfully']);
    }
}
