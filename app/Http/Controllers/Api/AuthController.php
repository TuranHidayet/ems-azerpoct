<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Requests\LoginUserRequest;
use App\Models\User;
use App\Models\Profile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\UserOtp;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    public function registerWithEmail(RegisterUserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role_id' => $data['role_id'] ?? null,
            'address' => $data['address'] ?? null,
            'building' => $data['building'] ?? null,
            'floor' => $data['floor'] ?? null,
            'apartment' => $data['apartment'] ?? null,
            'voen' => $data['voen'] ?? null,
        ]);

        Profile::create([
            'user_id' => $user->id,
            'fullname' => $user->name,
            'role_id' => $user->role_id,
        ]);

        $perPageOptions = [15, 20, 50];
        foreach ($perPageOptions as $perPage) {
            Cache::forget("users_perPage_{$perPage}");
        }

        event(new Registered($user));

        Log::info("Yeni istifadəçi qeydiyyatdan keçdi: user_id={$user->id}");

        return response()->json([
            'status' => 'success',
            'message' => 'Qeydiyyat tamamlandı. Email təsdiqi göndərildi.',
            'data' => [
                'user' => $user,
                'profile' => $user->profile
            ]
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
            'voen' => $request->voen ?? null,
        ]);

        if ($request->role_id) {
            $user->update(['role_id' => $request->role_id]);
        }

        Profile::create([
            'user_id' => $user->id,
            'data' => json_encode([]),
        ]);

        $perPageOptions = [15, 20, 50];
        foreach ($perPageOptions as $perPage) {
            Cache::forget("users_perPage_{$perPage}");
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

    // Login
    public function login(LoginUserRequest $request)
    {
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (!$user) {
            return response()->json([
                'message' => 'Email və ya şifrə yanlışdır',
                'status' => 'error'
            ], 401);
        }

        if ($user->is_deleted == 1) {
            return response()->json([
                'message' => 'Bu istifadəçi deaktiv edilib',
                'status' => 'error'
            ], 403);
        }

        if (!Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email və ya şifrə yanlışdır',
                'status' => 'error'
            ], 401);
        }

        Auth::login($user);

        $token = $user->createToken('api-token')->plainTextToken;

        $links = $user->links();

        Log::info("İstifadəçi login oldu", ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'message' => 'Giriş uğurla tamamlandı',
            'status' => 'success',
            'data' => [
                'user' => $user,
                'profile' => $user->profile,
                'token' => $token,
                'links' => $links,
            ]
        ]);
    }

    // Logout
    public function logout()
    {
        $user = Auth::user();
        $user->currentAccessToken()->delete();

        Log::info("İstifadəçi logout oldu", ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'message' => 'Çıxış uğurla tamamlandı',
            'status' => 'success'
        ]);
    }

    // OTP göndərmək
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

    // OTP təsdiqləmək və login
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
                'profile' => $user->profile,
                'token' => $token,
            ]
        ]);
    }
}
