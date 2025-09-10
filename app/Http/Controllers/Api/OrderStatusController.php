<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderStatus;
use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'Statuslar siyahısı',
            'data' => OrderStatus::all()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:50|unique:order_statuses,key',
            'title' => 'required|string|max:100',
        ]);

        $status = OrderStatus::create($validated);

        return response()->json([
            'message' => 'Yeni status əlavə edildi',
            'data' => $status
        ]);
    }

    public function show($id)
    {
        $status = OrderStatus::findOrFail($id);

        return response()->json([
            'message' => 'Status məlumatı',
            'data' => $status
        ]);
    }

    public function update(Request $request, $id)
    {
        $status = OrderStatus::findOrFail($id);

        $validated = $request->validate([
            'key' => 'sometimes|string|max:50|unique:order_statuses,key,' . $status->id,
            'title' => 'sometimes|string|max:100',
        ]);

        $status->update($validated);

        return response()->json([
            'message' => 'Status yeniləndi',
            'data' => $status
        ]);
    }

    public function destroy($id)
    {
        $status = OrderStatus::findOrFail($id);
        $status->delete();

        return response()->json([
            'message' => 'Status silindi',
        ]);
    }
}
