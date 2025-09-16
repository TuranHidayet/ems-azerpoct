<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Requests\LoginUserRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\UserOtp;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function registerWithEmail(RegisterUserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);

        if (isset($data['role_id'])) {
            $user->roles()->sync([$data['role_id']]);
        }

        // Email təsdiqi göndər
        event(new Registered($user));

        return response()->json([
            'status' => 'success',
            'message' => 'Qeydiyyat tamamlandı. Email təsdiqi göndərildi.',
            'data' => $user
        ], 201);
    }

    public function registerWithPhone(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'name' => 'required|string|max:255',
        ], [
            'phone.required' => 'Telefon nömrəsi boş ola bilməz',
            'phone.unique' => 'Bu telefon nömrəsi artıq istifadə olunub',
            'name.required' => 'Ad boş buraxıla bilməz',
        ]);

        $randomPassword = Hash::make(Str::random(12));

        $user = User::create([
            'phone' => $request->phone,
            'name' => $request->name,
            'password' => $randomPassword,
            'email' => null,
        ]);

        if ($request->role_id) {
            $user->roles()->sync([$request->role_id]);
        }

        $otpCode = rand(100000, 999999);
        $expiresAt = Carbon::now()->addMinutes(5);

        $user->otps()->create([
            'otp_code' => $otpCode,
            'expires_at' => $expiresAt
        ]);

        Log::info("OTP göndərildi", ['phone' => $user->phone, 'otp' => $otpCode]);

        return response()->json([
            'status' => 'success',
            'message' => 'OTP göndərildi, telefon təsdiqləməsini tamamlayın.',
        ]);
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
            'message' => 'Giriş uğurla tamamlandı',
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
            'message' => 'Çıxış uğurla tamamlandı',
            'status' => 'success'
        ]);
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
        ]);

        $user = User::firstOrCreate(
            ['phone' => $request->phone],
            ['name' => 'User'] 
        );

        $otpCode = rand(100000, 999999);
        $expiresAt = Carbon::now()->addMinutes(5);

        UserOtp::create([
            'user_id' => $user->id,
            'otp_code' => $otpCode,
            'expires_at' => $expiresAt,
        ]);

        Log::info("OTP göndərildi", ['phone' => $user->phone, 'otp' => $otpCode]);

        return response()->json([
            'status' => 'success',
            'message' => 'OTP göndərildi',
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'otp_code' => 'required|string',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'İstifadəçi tapılmadı'
            ], 404);
        }

        $otp = UserOtp::where('user_id', $user->id)
            ->where('otp_code', $request->otp_code)
            ->where('expires_at', '>', Carbon::now())
            ->latest()
            ->first();

        if (!$otp) {
            return response()->json([
                'status' => 'error',
                'message' => 'OTP səhvdir və ya müddəti keçib'
            ], 400);
        }

        $user->update([
            'phone_verified_at' => Carbon::now(),
        ]);

        $otp->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'OTP təsdiqləndi, login uğurlu oldu',
            'data' => [
                'user' => $user,
                'token' => $token,
            ]
        ]);
    }
}
