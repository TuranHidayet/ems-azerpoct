<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PermissionLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PermissionLinkController extends Controller
{
    public function index()
    {
        return response()->json(PermissionLink::with('permission')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'permission_id' => 'required|exists:permissions,id',
            'url' => 'required|string|max:255',
            'front_link' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $link = PermissionLink::create($validated);

        Log::info("Yeni backend link yaradıldı", ['id' => $link->id, 'url' => $link->url, 'front_link' => $link->front_link,]);

        return response()->json([
            'status' => 'success',
            'message' => 'Permission link uğurla yaradıldı',
            'data' => $link
        ]);
    }

    public function show($id)
    {
        $link = PermissionLink::with('permission')->findOrFail($id);
        return response()->json($link);
    }

    public function update(Request $request, $id)
    {
        $link = PermissionLink::findOrFail($id);

        $validated = $request->validate([
            'permission_id' => 'sometimes|exists:permissions,id',
            'url' => 'sometimes|string|max:255',
            'front_link' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        $link->update($validated);

        Log::info("İcazə linki yeniləndi", [
            'id' => $link->id,
            'url' => $link->url,
            'front_link' => $link->front_link,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Permission link uğurla yeniləndi',
            'data' => $link
        ]);
    }

    public function destroy($id)
    {
        $link = PermissionLink::findOrFail($id);
        $link->delete();

        Log::info("Backend link silindi", ['id' => $id]);

        return response()->json([
            'status' => 'success',
            'message' => 'Permission link silindi'
        ]);
    }
}
