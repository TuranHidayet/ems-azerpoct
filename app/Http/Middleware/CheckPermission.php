<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\PermissionLink;
use App\Models\FrontendLink;

class CheckPermission
{
    public function handle(Request $request, Closure $next, $permission = null)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Giriş tələb olunur'
            ], 401);
        }

        if ($permission && !$user->hasPermission($permission)) {
            Log::warning("İcazə yoxdur", [
                'user_id' => $user->id,
                'permission' => $permission,
                'route' => $request->route()->uri()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Bu əməliyyatı etmək üçün icazəniz yoxdur'
            ], 403);
        }

        $currentPath = '/' . ltrim($request->path(), '/');

        $permissionLink = PermissionLink::where('url', $currentPath)->first();
        $frontendLink   = FrontendLink::where('link', $currentPath)->first();

        if ($permissionLink || $frontendLink) {
            $permissionKey = $permissionLink->permission->key ?? $frontendLink->permission->key ?? null;

            if ($permissionKey && !$user->hasPermission($permissionKey)) {
                Log::warning("Link üzrə icazə yoxdur", [
                    'user_id' => $user->id,
                    'link' => $currentPath,
                    'permission_key' => $permissionKey
                ]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Bu səhifəyə keçid icazəniz yoxdur'
                ], 403);
            }
        }

        return $next($request);
    }
}
