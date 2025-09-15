<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Requests\LoginUserRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function register(RegisterUserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);

        if (isset($data['role_id'])) {
            $user->roles()->sync([$data['role_id']]);
        }

        Log::info("İstifadəçi qeydiyyatdan keçdi", ['user_id' => $user->id, 'email' => $user->email, 'role_id' => $data['role_id'] ?? null]);

        return response()->json([
            'status' => 'success',
            'message' => 'Qeydiyyat uğurla tamamlandı',
            'data' => $user->load('roles')
        ], 201);
    }

    public function login(LoginUserRequest $request)
    {
        $credentials = $request->validated();

        if (!Auth::attempt($credentials)) {
            Log::warning("Failed login attempt", ['email' => $credentials['email']]);
            return response()->json([
                'message' => 'Email və ya şifrə yanlışdır',
                'status' => 'error'
            ], 401);
        }

        $user = Auth::user();
        $token = $user->createToken('api-token')->plainTextToken;

        Log::info("User login", ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'message' => 'Login uğurla tamamlandı',
            'status' => 'success',
            'data' => [
                'user' => $user,
                'token' => $token
            ]
        ]);
    }

    public function logout()
    {
        $user = Auth::user();
        $user->currentAccessToken()->delete();

        Log::info("User logout", ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'message' => 'Logout uğurla tamamlandı',
            'status' => 'success'
        ]);
    }
}
