<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderSource;
use Illuminate\Http\Request;

class OrderSourceController extends Controller
{
    public function index()
    {
        return response()->json(OrderSource::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|unique:order_sources,name'
        ]);

        $source = OrderSource::create($data);

        return response()->json([
            'message' => 'Source yaradıldı',
            'data' => $source
        ], 201);
    }

    public function destroy(OrderSource $orderSource)
    {
        $orderSource->delete();
        return response()->json(['message' => 'Source silindi']);
    }
}
