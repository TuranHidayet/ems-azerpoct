<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FrontendLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FrontendLinkController extends Controller
{
    public function index()
    {
        return response()->json(FrontendLink::with('permission')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'permission_id' => 'required|exists:permissions,id',
            'link' => 'required|string|max:255',
            'platform' => 'required|string|max:50',
            'description' => 'nullable|string',
        ]);

        $link = FrontendLink::create($validated);

        Log::info("Yeni frontend link yaradıldı", ['id' => $link->id, 'link' => $link->link]);

        return response()->json([
            'status' => 'success',
            'message' => 'Frontend link uğurla yaradıldı',
            'data' => $link
        ]);
    }

    public function show($id)
    {
        $link = FrontendLink::with('permission')->findOrFail($id);
        return response()->json($link);
    }

    public function update(Request $request, $id)
    {
        $link = FrontendLink::findOrFail($id);

        $validated = $request->validate([
            'permission_id' => 'sometimes|exists:permissions,id',
            'link' => 'sometimes|string|max:255',
            'platform' => 'sometimes|string|max:50',
            'description' => 'nullable|string',
        ]);

        $link->update($validated);

        Log::info("Frontend link yeniləndi", ['id' => $link->id]);

        return response()->json([
            'status' => 'success',
            'message' => 'Frontend link uğurla yeniləndi',
            'data' => $link
        ]);
    }

    public function destroy($id)
    {
        $link = FrontendLink::findOrFail($id);
        $link->delete();

        Log::info("Frontend link silindi", ['id' => $id]);

        return response()->json([
            'status' => 'success',
            'message' => 'Frontend link silindi'
        ]);
    }
}
