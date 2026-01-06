<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Request as UserRequest;
use Illuminate\Support\Facades\Log;

class RequestsController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if (in_array($user->role, ['admin', 'dispatcher'])) {
            $requests = UserRequest::with('user')->latest()->get();
        } else {
            $requests = UserRequest::with('user')
                ->where('user_id', $user->id)
                ->latest()
                ->get();
        }

        return response()->json([
            'success' => true,
            'data' => $requests
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|in:complaint,query',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
        ]);

        $req = UserRequest::create([
            'user_id' => auth()->id(),
            'type' => $request->type,
            'title' => $request->title,
            'description' => $request->description,
        ]);

        Log::info('Yeni sorğu/şikayət yaradıldı', ['request_id' => $req->id, 'user_id' => auth()->id()]);

        return response()->json([
            'success' => true,
            'message' => 'Sorğunuz göndərildi',
            'data' => $req
        ]);
    }

    public function show($id)
    {
        $req = UserRequest::with('user')->findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $req
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $req = UserRequest::findOrFail($id);
        $request->validate([
            'status' => 'required|in:pending,in_progress,resolved'
        ]);

        $req->status = $request->status;
        $req->save();

        Log::info('Sorğunun statusu dəyişdirildi', ['request_id' => $id, 'status' => $req->status]);

        return response()->json([
            'success' => true,
            'message' => 'Status yeniləndi',
            'data' => $req
        ]);
    }

    public function destroy($id)
    {
        $req = UserRequest::findOrFail($id);
        $user = auth()->user();

        if ($user->role === 'user' && $req->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Siz bu sorğunu silə bilməzsiniz'
            ], 403);
        }

        $req->delete();

        Log::info('Sorğu silindi', ['request_id' => $id, 'user_id' => $user->id]);

        return response()->json([
            'success' => true,
            'message' => 'Sorğu silindi'
        ]);
    }

}
