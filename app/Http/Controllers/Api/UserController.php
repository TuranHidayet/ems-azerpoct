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
use App\Services\UserFilterService;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->all();
        $perPage = $filters['per_page'] ?? 20;

        $cacheKey = "users_" . md5(json_encode($filters)) . "_perPage_{$perPage}";

        // Cache tags istifadə olunur, paginator array şəklində saxlanır
        $users = Cache::tags('users')->remember($cacheKey, 60, function () use ($filters, $perPage) {
            $filters['per_page'] = $perPage;
            $paginator = (new UserFilterService())->filter($filters);
            return $paginator->toArray(); // burda array-ə çeviririk
        });

        // latest_password əlavə olunur
        foreach ($users['data'] as &$user) {
            $user['latest_password'] = User::find($user['id'])->latest_password;
        }

        return response()->json([
            'status'  => true,
            'message' => 'İstifadəçilər uğurla göstərildi',
            'data'    => $users,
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

        // Cache yenilənir
        Cache::tags('users')->flush();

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

        // Cache yenilənir
        Cache::tags('users')->flush();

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

    public function adminUsers()
    {
        $admins = User::admins()->get();

        return response()->json([
            'message' => 'Adminlər uğurla göstərildi',
            'status' => true,
            'data' => $admins
        ]);
    }

    public function getCouriers()
    {
        $couriers = User::couriers()->get();

        return response()->json([
            'status' => true,
            'data' => $couriers
        ]);
    }

    public function getCorporates()
    {
        $corporates = User::corporates()->get();

        return response()->json([
            'status' => true,
            'data' => $corporates
        ]);
    }

    public function getIndividuals()
    {
        $individuals = User::individuals()->get();

        return response()->json([
            'status' => true,
            'data' => $individuals
        ]);
    }

    public function destroy($id)
    {
        $user = User::with('orders')->findOrFail($id);

        $user->update(['is_deleted' => 1]);
        $user->orders()->update(['is_deleted' => 1]);

        // Cache yenilənir
        Cache::tags('users')->flush();

        Log::info("İstifadəçi soft delete edildi: #{$user->id}, email: {$user->email}");

        return response()->json([
            "status" => "success",
            'message' => 'İstifadəçi uğurla silindi (is_deleted=1)'
        ]);
    }

    public function restore($id)
    {
        $user = User::withoutGlobalScope('not_deleted')->findOrFail($id);

        $user->update(['is_deleted' => 0]);
        $user->orders()->withoutGlobalScope('not_deleted')->update(['is_deleted' => 0]);

        // Cache yenilənir
        Cache::tags('users')->flush();

        Log::info("İstifadəçi və order-ləri bərpa edildi: #{$user->id}");

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçi və onun order-ləri uğurla bərpa edildi'
        ]);
    }
}
