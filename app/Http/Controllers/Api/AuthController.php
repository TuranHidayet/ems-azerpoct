<?php

namespace App\Http\Controllers\Api;

use App\Helpers\SmsHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginUserRequest;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Mail\ResetPasswordMail;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserOtp;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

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
            'type'     => 'individual',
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

//    public function registerWithPhone(Request $request)
//    {
//        $request->validate([
//            'phone' => 'required|string|max:20',
//            'name' => 'required|string|max:255',
//        ], [
//            'phone.required' => 'Telefon nömrəsi boş ola bilməz',
//            'phone.unique' => 'Bu telefon nömrəsi artıq istifadə olunub',
//            'name.required' => 'Ad boş buraxıla bilməz',
//        ]);
//
//        $randomPassword = Hash::make(Str::random(12));
//
//        $user = User::create([
//            'phone' => $request->phone,
//            'name' => $request->name,
//            'password' => $randomPassword,
//            'email' => null,
//            'voen' => $request->voen ?? null,
//        ]);
//
//        if ($request->role_id) {
//            $user->update(['role_id' => $request->role_id]);
//        }
//
//        Profile::create([
//            'user_id' => $user->id,
//            'data' => json_encode([]),
//        ]);
//
//        $perPageOptions = [15, 20, 50];
//        foreach ($perPageOptions as $perPage) {
//            Cache::forget("users_perPage_{$perPage}");
//        }
//
//        $otpCode = rand(100000, 999999);
//        $expiresAt = Carbon::now()->addMinutes(5);
//
//        $user->otps()->create([
//            'otp_code' => $otpCode,
//            'expires_at' => $expiresAt
//        ]);
//
//        SmsHelper::sendSmsOtp($user->phone, "Sizin OTP kodunuz: $otpCode");
//
//        Log::info("OTP göndərildi", ['phone' => $user->phone, 'otp' => $otpCode]);
//
//        return response()->json([
//            'status' => 'success',
//            'message' => 'OTP göndərildi, telefon təsdiqləməsini tamamlayın.',
//            'data'   => [
//                'user_id' => $user->id,
//                'phone'   => $user->phone
//            ]
//        ]);
//    }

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

    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'name' => 'nullable|string|max:255',
        ]);

        $isNewUser = false;
        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            $user = User::create([
                'phone' => $request->phone,
                'name' => $request->name ?? 'User',
                'password' => Hash::make(Str::random(12)),
            ]);

            Profile::create([
                'user_id' => $user->id,
                'data' => json_encode([]),
            ]);

            $isNewUser = true;
            Log::info("Yeni istifadəçi yaradıldı", ['phone' => $user->phone]);
        }

        $blockedOtp = UserOtp::where('user_id', $user->id)
            ->where('blocked_until', '>', Carbon::now())
            ->first();

        if ($blockedOtp) {
            $remainingTime = Carbon::now()->diffInMinutes($blockedOtp->blocked_until);
            return response()->json([
                'status' => 'error',
                'message' => "Çox sayda OTP göndərmə cəhdi. Yenidən cəhd etmək üçün gözləyin.",
                'remaining_minutes' => $remainingTime
            ], 429);
        }

        $otp = UserOtp::where('user_id', $user->id)
            ->where('created_at', '>', Carbon::now()->subHour())
            ->orderBy('created_at', 'desc')
            ->first();

        if ($otp) {
            if ($otp->attempts >= 5) {
                $otp->update([
                    'blocked_until' => Carbon::now()->addHour()
                ]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'OTP göndərmə limiti keçilib. 1 saat sonra yenidən cəhd edin.',
                    'remaining_minutes' => 60
                ], 429);
            }

            if ($otp->updated_at) {
                $secondsSinceLastSend = Carbon::parse($otp->updated_at)->diffInSeconds(Carbon::now());

                if ($secondsSinceLastSend < 30) {
                    $remainingSeconds = 30 - $secondsSinceLastSend;
                    return response()->json([
                        'status' => 'error',
                        'message' => "OTP göndərmə üçün gözləyin.",
                        'remaining_seconds' => $remainingSeconds
                    ], 429);
                }
            }

            $otpCode = rand(100000, 999999);
            $otp->update([
                'otp_code' => $otpCode,
                'expires_at' => Carbon::now()->addMinutes(5),
                'attempts' => $otp->attempts + 1,
            ]);

            $sendCount = $otp->attempts;
        } else {
            $otpCode = rand(100000, 999999);
            $otp = $user->otps()->create([
                'otp_code' => $otpCode,
                'expires_at' => Carbon::now()->addMinutes(5),
                'attempts' => 1,
                'blocked_until' => null,
            ]);

            $sendCount = 1;
        }

        SmsHelper::sendSmsOtp($user->phone, "Sizin OTP kodunuz: $otp->otp_code");

        Log::info("OTP göndərildi", [
            'phone' => $user->phone,
            'otp' => $otp->otp_code,
            'send_count' => $sendCount,
            'is_new_user' => $isNewUser
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $isNewUser ? 'Qeydiyyat başladı. OTP göndərildi.' : 'OTP göndərildi',
            'data' => [
                'user_id' => $user->id,
                'phone' => $user->phone,
                'is_new_user' => $isNewUser,
                'remaining_attempts' => 5 - $sendCount
            ]
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'otp_code' => 'required|string|size:6',
        ]);

        $user = User::where('phone', $request->phone)->first();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'İstifadəçi tapılmadı'
            ], 404);
        }

        $otp = UserOtp::where('user_id', $user->id)
            ->where('expires_at', '>', Carbon::now())
            ->latest()
            ->first();

        if (!$otp) {
            return response()->json([
                'status' => 'error',
                'message' => 'OTP müddəti keçib və ya mövcud deyil. Yeni OTP göndərin.'
            ], 400);
        }

        if ($otp->otp_code != $request->otp_code) {
            return response()->json([
                'status' => 'error',
                'message' => 'OTP kodu səhvdir'
            ], 400);
        }

        $wasVerified = !is_null($user->phone_verified_at);

        if (!$wasVerified) {
            $user->update(['phone_verified_at' => Carbon::now()]);
        }

        UserOtp::where('user_id', $user->id)->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        Log::info("OTP təsdiqləndi", [
            'phone' => $user->phone,
            'user_id' => $user->id,
            'was_verified' => $wasVerified
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $wasVerified ? 'Login uğurlu oldu' : 'Qeydiyyat tamamlandı və login edildi',
            'data' => [
                'user' => $user,
                'profile' => $user->profile,
                'token' => $token,
            ]
        ]);
    }

    public function forgotPasswordEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        $token = Str::random(60);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => Hash::make($token),
                'created_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMinutes(30)
            ]
        );

        Mail::to($request->email)->send(new ResetPasswordMail($token));

        Log::info('Şifrə sıfırlama email göndərildi', ['user_id' => $user->id, 'email' => $user->email]);

        Log::info('TEST RESET TOKEN', ['token' => $token]);

        return response()->json([
            'status' => 'success',
            'message' => 'Şifrə sıfırlama linki email-ə göndərildi.'
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (Carbon::parse($reset->expires_at)->isPast()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token vaxtı keçib. Yenidən sorğu göndərin.'
            ], 400);
        }

        if (!$reset || !Hash::check($request->token, $reset->token)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token səhvdir və ya vaxtı keçib.'
            ], 400);
        }

        $user = User::where('email', $request->email)->first();

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        Log::info('Şifrə yeniləndi', ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'status' => 'success',
            'message' => 'Şifrə uğurla yeniləndi.'
        ]);
    }

    public function forgotPasswordOtpSms(Request $request)
    {
        $request->validate([
            'phone' => 'required|exists:users,phone',
        ]);

        $user = User::where('phone', $request->phone)->first();

        // Son OTP yoxla
        $otpRecord = UserOtp::where('user_id', $user->id)->latest()->first();

        // Əgər blok var
        if ($otpRecord && $otpRecord->blocked_until && Carbon::parse($otpRecord->blocked_until)->isFuture()) {
            $remainingMinutes = Carbon::parse($otpRecord->blocked_until)->diffInMinutes(now());
            return response()->json([
                'status' => 'error',
                'message' => 'Çox sayda OTP göndərmə cəhdi. Yenidən cəhd etmək üçün gözləyin.',
                'remaining_minutes' => $remainingMinutes
            ], 429);
        }

        // Əgər mövcud OTP varsa, limit yoxla
        if ($otpRecord) {
            if ($otpRecord->attempts >= 5) {
                $otpRecord->update([
                    'blocked_until' => now()->addHour()
                ]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'OTP göndərmə limiti keçilib. 1 saat sonra yenidən cəhd edin.',
                    'remaining_minutes' => 60
                ], 429);
            }

            if ($otpRecord->updated_at && Carbon::parse($otpRecord->updated_at)->diffInSeconds(now()) < 30) {
                $remainingSeconds = 30 - Carbon::parse($otpRecord->updated_at)->diffInSeconds(now());
                return response()->json([
                    'status' => 'error',
                    'message' => 'OTP göndərmə üçün gözləyin.',
                    'remaining_seconds' => $remainingSeconds
                ], 429);
            }

            // Yeni OTP yaradılır
            $otpCode = rand(100000, 999999);
            $otpRecord->update([
                'otp_code' => $otpCode,
                'attempts' => $otpRecord->attempts + 1,
                'expires_at' => now()->addMinutes(3),
            ]);
            $sendCount = $otpRecord->attempts;
        } else {
            // İlk dəfə OTP yaradılır
            $otpCode = rand(100000, 999999);
            $otpRecord = UserOtp::create([
                'user_id' => $user->id,
                'otp_code' => $otpCode,
                'attempts' => 1,
                'expires_at' => now()->addMinutes(3),
                'blocked_until' => null
            ]);
            $sendCount = 1;
        }

        // SMS göndər
        SmsHelper::sendSmsOtp($user->phone, "Şifrə yeniləmə kodunuz: $otpRecord->otp_code");

        return response()->json([
            'status' => 'success',
            'message' => 'OTP kod nömrəyə göndərildi.',
            'data' => [
                'user_id' => $user->id,
                'phone' => $user->phone,
                'remaining_attempts' => 5 - $sendCount
            ]
        ]);
    }

    public function resetPasswordWithOtpSms(Request $request)
    {
        $request->validate([
            'phone' => 'required|exists:users,phone',
            'otp' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'İstifadəçi tapılmadı.'
            ], 404);
        }

        $otpRecord = UserOtp::where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'status' => 'error',
                'message' => 'OTP tapılmadı və ya vaxtı keçib.'
            ], 400);
        }

        // OTP yoxlanışı
        if ($otpRecord->otp_code != $request->otp) {
            // limit yoxlama / səhv sayını artırmaq istəsək burada əlavə edə bilərik
            return response()->json([
                'status' => 'error',
                'message' => 'OTP yanlışdır.'
            ], 400);
        }

        // Şifrəni yenilə
        $user->update([
            'password' => Hash::make($request->password)
        ]);

        // OTP-ni sil
        $otpRecord->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Şifrə uğurla yeniləndi.'
        ]);
    }
}
