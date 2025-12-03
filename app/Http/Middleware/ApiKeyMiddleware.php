<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ApiKey;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('Authorization');

        if ($header && strpos($header, 'ApiKey ') === 0) {
            $header = substr($header, 7);
        }

        if (!$header) {
            return response()->json([
                'status' => false,
                'message' => 'API key tapılmadı'
            ], 401);
        }

        $apiKeyRecord = ApiKey::with('user')->where('api_key', $header)->first();

        if (!$apiKeyRecord) {
            return response()->json([
                'status' => false,
                'message' => 'Yanlış API key'
            ], 401);
        }

        $request->merge(['auth_user' => $apiKeyRecord->user]);

        return $next($request);
    }
}

