<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorporateRegisterRequest;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class CorporateRegisterController extends Controller
{
    public function store(CorporateRegisterRequest $request)
    {
        try {
            // Log giriş
            Log::info('Corporate register attempt', ['email' => $request->email]);

            // 1. User yarat
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'voen' => $request->voen,
                'role_id' => $request->role_id,
                'type' => 'corporate',
                'password' => Hash::make($request->password),
            ]);

            // 2. Bank məlumatını əlavə et
            $bank = UserBankAccount::create([
                'user_id' => $user->id,
                'currency' => $request->currency,
                'bank_name' => $request->bank_name,
                'branch_code' => $request->branch_code,
                'bank_voen' => $request->bank_voen,
                'swift_code' => $request->swift_code,
                'correspondent_account' => $request->correspondent_account,
                'beneficiary_name' => $request->beneficiary_name,
                'beneficiary_account' => $request->beneficiary_account,
                'beneficiary_voen' => $request->beneficiary_voen,
            ]);

            Log::info('Corporate user created successfully', ['user_id' => $user->id]);

            return response()->json([
                'status' => 'success',
                'message' => 'Corporate istifadəçi uğurla yaradıldı',
                'data' => [
                    'user' => $user,
                    'bank' => $bank
                ]
            ], 201);

        } catch (\Exception $e) {

            Log::error('Corporate register failed', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Qeydiyyat zamanı xəta baş verdi',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
