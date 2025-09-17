<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckPermission
{
    public function handle(Request $request, Closure $next, $permission)
    {
        $user = $request->user();

        if (!$user || !$user->hasPermission($permission)) {
            Log::warning("İcazə yoxdur", [
                'user_id' => $user?->id,
                'permission' => $permission,
                'route' => $request->route()->uri()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Bu əməliyyatı etmək üçün icazəniz yoxdur'
            ], 403);
        }

        return $next($request);
    }
}
