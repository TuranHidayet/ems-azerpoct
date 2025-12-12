<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('Authorization');

        if (strpos($apiKey, 'Bearer ') === 0) {
            $apiKey = substr($apiKey, 7);
        }

        if (!$apiKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'API Key tələb olunur'
            ], 401);
        }

        $key = DB::table('api_keys')
            ->where('api_key', $apiKey)
            ->first();

        if (!$key) {
            return response()->json([
                'status' => 'error',
                'message' => 'Yanlış və ya deaktiv API Key'
            ], 401);
        }

        $request->merge(['api_user_id' => $key->user_id]);

        return $next($request);
    }
}
