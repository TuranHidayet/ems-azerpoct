<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LogEntry;
use App\Services\ActivityLogger;

class LogController extends Controller
{
    protected $logger;

    public function __construct(ActivityLogger $logger)
    {
        $this->logger = $logger;
    }

    public function index(Request $request)
    {
        $query = LogEntry::query();

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('model')) {
            $query->where('model', $request->model);
        }

        if ($request->filled('model_id')) {
            $query->where('model_id', $request->model_id);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 20));

        return response()->json($logs);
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
            'tags' => 'nullable|string'
        ]);

        $this->logger->log($data);

        return response()->json([
            'message' => 'Log successfully created',
            'data' => $data
        ], 201);
    }
}
