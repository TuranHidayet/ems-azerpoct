<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Promocode\{
    StorePromocodeRequest,
    UpdatePromocodeRequest,
    ApplyPromocodeRequest
};
use App\Models\Promocode;

class PromocodeController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => true,
            'message' => 'Promokodlar siyahısı',
            'data' => Promocode::latest()->get()
        ]);
    }

    public function store(StorePromocodeRequest $request)
    {
        $promocode = Promocode::create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Promokod yaradıldı',
            'data' => $promocode
        ], 201);
    }

    public function show(Promocode $promocode)
    {
        return response()->json([
            'status' => true,
            'message' => 'Promokod məlumatı',
            'data' => $promocode
        ]);
    }

    public function update(UpdatePromocodeRequest $request, Promocode $promocode)
    {
        $promocode->update($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Promokod yeniləndi',
            'data' => $promocode
        ]);
    }

    public function destroy(Promocode $promocode)
    {
        $promocode->delete();

        return response()->json([
            'status' => true,
            'message' => 'Promokod silindi',
            'data' => null
        ]);
    }

    public function apply(ApplyPromocodeRequest $request)
    {
        $promocode = Promocode::where('code', $request->code)->first();
        $total = $request->order_total;

        if (!$promocode->isValid()) {
            return response()->json([
                'status' => false,
                'message' => 'Promokod aktiv deyil',
                'data' => null
            ], 422);
        }

        if ($total < $promocode->minimum_order) {
            return response()->json([
                'status' => false,
                'message' => 'Minimum sifariş məbləği ödənmir',
                'data' => null
            ], 422);
        }

        $discount = $promocode->calculateDiscount($total);
        $final = $total - $discount;

        return response()->json([
            'status' => true,
            'message' => 'Promokod tətbiq edildi',
            'data' => [
                'original_total' => $total,
                'discount' => $discount,
                'final_total' => $final
            ]
        ]);
    }
}


