<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExtraService;
use App\Http\Requests\StoreExtraServiceRequest;
use App\Http\Requests\UpdateExtraServiceRequest;

class ExtraServiceController extends Controller
{
    public function index()
    {
        return response()->json(ExtraService::all());
    }

    public function store(StoreExtraServiceRequest $request)
    {
        $extraService = ExtraService::create($request->validated());


        return response()->json([
            'message' => 'Əlavə xidmət yaradıldı',
            'data' => $extraService,
        ], 201);
    }

    public function show(ExtraService $extraService)
    {
        return response()->json($extraService);
    }

    public function update(UpdateExtraServiceRequest $request, ExtraService $extraService)
    {
        $extraService->update($request->validated());


        return response()->json([
            'message' => 'Əlavə xidmət yeniləndi',
            'data' => $extraService,
        ]);
    }

    public function destroy(ExtraService $extraService)
    {
        $extraService->delete();

        return response()->json([
            'message' => 'Əlavə xidmət silindi',
        ]);
    }
}

