<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Permission\StorePermissionRequest;
use App\Models\Permission;
use Illuminate\Support\Facades\Log;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::all();
        Log::info("Bütün icazələr siyahılandı", ['count' => $permissions->count()]);

        return response()->json([
            'status' => 'success',
            'data' => $permissions
        ]);
    }

    public function store(StorePermissionRequest $request)
    {
        $permission = Permission::create($request->validated());
        Log::info("Yeni icazə yaradıldı", ['permission' => $permission]);

        return response()->json([
            'status' => 'success',
            'message' => 'İcazə uğurla yaradıldı',
            'data' => $permission
        ], 201);
    }

    public function show(Permission $permission)
    {
        return response()->json([
            'status' => 'success',
            'data' => $permission
        ]);
    }

    public function update(StorePermissionRequest $request, Permission $permission)
    {
        $permission->update($request->validated());
        Log::info("İcazə yeniləndi", ['permission' => $permission]);

        return response()->json([
            'status' => 'success',
            'message' => 'İcazə uğurla yeniləndi',
            'data' => $permission
        ]);
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();
        Log::warning("İcazə silindi", ['permission_id' => $permission->id]);

        return response()->json([
            'status' => 'success',
            'message' => 'İcazə uğurla silindi'
        ]);
    }
}
