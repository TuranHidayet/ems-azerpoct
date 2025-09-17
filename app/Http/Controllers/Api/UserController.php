<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles')->get();

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçilər uğurla göstərildi',
            'data' => $users
        ]);
    }

    public function show($id)
    {
        $user = User::with('roles')->findOrFail($id);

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

        Log::info("İstifadəçi məlumatları yeniləndi", ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçi məlumatları uğurla yeniləndi',
            'data' => $user
        ]);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        $user->roles()->detach();

        $user->delete();

        Log::info("İstifadəçi silindi: #{$user->id}, email: {$user->email}");

        return response()->json([
            "status" => "success",
            'message' => 'İstifadəçi uğurla silindi'
        ]);
    }

    public function assignRole(Request $request, $userId)
    {
        $request->validate([
            'roles' => 'required|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user = User::findOrFail($userId);

        $user->roles()->syncWithoutDetaching($request->roles);

        foreach ($request->roles as $roleId) {
            $role = \App\Models\Role::find($roleId);
            if ($role->name === 'courier') {
                \App\Models\CourierProfile::firstOrCreate(['user_id' => $user->id]);
            }
            if ($role->name === 'customer') {
                \App\Models\CustomerProfile::firstOrCreate(['user_id' => $user->id]);
            }
            if ($role->name === 'manager') {
                \App\Models\ManagerProfile::firstOrCreate(['user_id' => $user->id]);
            }
        }

        $user->refresh();

        return response()->json([
            'message' => 'Roles assigned successfully',
            'roles' => $user->roles,
            'profile' => [
                'courier' => $user->courierProfile,
                'customer' => $user->customerProfile,
                'manager' => $user->managerProfile,
            ]
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $user,
            'roles' => $user->roles->pluck('name'),
            'profile' => [
                'courier' => $user->courierProfile,
                'customer' => $user->customerProfile,
                'manager' => $user->managerProfile,
            ]
        ]);
    }
}
