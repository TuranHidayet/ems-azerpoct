<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ActivityLogger;
use App\Http\Resources\LogResource;
use App\Services\LogFilterService;

class LogController extends Controller
{
    protected ActivityLogger $logger;

    public function __construct(ActivityLogger $logger)
    {
        $this->logger = $logger;
    }


    public function index(Request $request, LogFilterService $filterService)
    {
        $logs = $filterService->filter($request->all());

        return LogResource::collection($logs);
    }


    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|string',
            'action' => 'required|string',
            'model' => 'nullable|string',
            'model_id' => 'nullable|string',
            'payload' => 'nullable|array',
            'changes' => 'nullable|array',
            'tags' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $this->logger->log($data);

        return response()->json([
            'message' => 'Log uğurla yaradıldı.',
        ], 201);
    }
}
