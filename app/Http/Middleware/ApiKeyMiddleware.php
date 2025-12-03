<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $apiKey = $request->header('Authorization');

        if ($apiKey && str_starts_with($apiKey, 'Bearer ')) {
            $apiKey = substr($apiKey, 7);
        }

        $validKey = env('API_ACCESS_KEY');

        if (!$apiKey || $apiKey !== $validKey) {
            return response()->json([
                'status' => false,
                'message' => 'API açarı yanlışdır və ya göndərilməyib'
            ], 401);
        }

        return $next($request);
    }
}
