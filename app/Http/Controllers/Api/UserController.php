<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 20);

        $cacheKey = "users_perPage_{$perPage}";

        $users = Cache::remember($cacheKey, 60, function () use ($perPage) {
            return User::with('role')->latest()->paginate($perPage);
        });

        Log::info("İstifadəçilər cache ilə çağırıldı (perPage: {$perPage})");

        return response()->json([
            'status'  => true,
            'message' => 'İstifadəçilər uğurla göstərildi',
            'data'    => $users->toArray(),
        ]);
    }

    public function show($id)
    {
        $user = User::with('role')->findOrFail($id);

        Log::info("User məlumatları göstərildi: #{$user->id}, email: {$user->email}");

        return response()->json([
            "status" => "success",
            'message' => 'İstifadəçi məlumatları uğurla göstərildi',
            'data' => $user
        ]);
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $user = User::findOrFail($id);
        $validated = $request->validated();

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        Cache::forget('users_perPage_20');

        Log::info("İstifadəçi məlumatları yeniləndi", ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçi məlumatları uğurla yeniləndi',
            'data' => $user
        ]);
    }

    public function assignRole(Request $request, $userId)
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = User::findOrFail($userId);

        $user->update(['role_id' => $request->role_id]);

        $role = Role::findOrFail($request->role_id);

        return response()->json([
            'message' => 'Rol uğurla təyin edildi',
            'role' => $role
        ]);
    }

    public function invoices($id)
    {
        $user = User::findOrFail($id);
        return response()->json([
            'user' => $user->name,
            'invoices' => $user->invoices
        ]);
    }


    public function destroy($id)
    {
        $user = User::with('orders')->findOrFail($id);

        $user->update(['is_deleted' => 1]);

        $user->orders()->update(['is_deleted' => 1]);

        Log::info("İstifadəçi soft delete edildi: #{$user->id}, email: {$user->email}");

        return response()->json([
            "status" => "success",
            'message' => 'İstifadəçi uğurla silindi (is_deleted=1)'
        ]);
    }

    public function restore($id)
    {
        // Global scope var, ona görə onu bypass edirik
        $user = User::withoutGlobalScope('not_deleted')->findOrFail($id);

        // User və bağlı order-lərin is_deleted = 0 edirik
        $user->update(['is_deleted' => 0]);
        $user->orders()->withoutGlobalScope('not_deleted')->update(['is_deleted' => 0]);

        Log::info("İstifadəçi və order-ləri bərpa edildi: #{$user->id}");

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçi və onun order-ləri uğurla bərpa edildi'
        ]);
    }
}
