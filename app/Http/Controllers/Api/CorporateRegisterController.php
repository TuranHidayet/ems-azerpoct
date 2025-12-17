<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Corporate\CorporateEditRequest;
use App\Http\Requests\Corporate\CorporateRegisterRequest;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CorporateRegisterController extends Controller
{
    public function show($id)
    {
        $user = User::with('bankAccount')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $user
        ]);
    }
    public function store(CorporateRegisterRequest $request)
    {
        try {
            Log::info('Corporate register attempt', ['email' => $request->email]);

            $plainPassword = $request->password ?? Str::random(10);
            $hashedPassword = Hash::make($plainPassword);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'voen' => $request->voen,
                'role_id' => $request->role_id,
                'address' => $request->address,
                'building' => $request->building,
                'floor' => $request->floor,
                'apartment' => $request->apartment,
                'type' => 'corporate',
                'password' => $hashedPassword,
            ]);

            // Faylları yoxlayın və saxlayın
            $uploadedFiles = [];
            if ($request->hasFile('files')) {
                $files = $request->file('files');
                if (!is_array($files)) $files = [$files];

                foreach ($files as $index => $file) {
                    if ($file && $file->isValid()) {
                        $path = $file->store('user_bank_accounts', 'public');
                        $uploadedFiles[] = $path;
                    }
                }
            }

            $bank = UserBankAccount::create([
                'user_id' => $user->id,
                'currency' => $request->currency,
                'bank_name' => $request->bank_name,
                'bank_email' => $request->bank_email,
                'bank_phone' => $request->bank_phone,
                'bank_address' => $request->bank_address,
                'branch_code' => $request->branch_code,
                'bank_voen' => $request->bank_voen,
                'swift_code' => $request->swift_code,
                'correspondent_account' => $request->correspondent_account,
                'beneficiary_name' => $request->beneficiary_name,
                'beneficiary_account' => $request->beneficiary_account,
                'beneficiary_voen' => $request->beneficiary_voen,
                'files' => !empty($uploadedFiles) ? $uploadedFiles : null
            ]);

            // Plain password-u logla və ya UserPasswordLog-da saxla
            \App\Models\UserPasswordLog::create([
                'user_id' => $user->id,
                'password' => $plainPassword,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Corporate istifadəçi uğurla yaradıldı',
                'data' => [
                    'user' => $user,
                    'bank' => $bank,
                    'plain_password' => $plainPassword, // admin üçün qaytarılır
                ]
            ], 201);

        } catch (\Exception $e) {
            Log::error('Corporate register failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Qeydiyyat zamanı xəta baş verdi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(CorporateEditRequest $request, $id)
    {
        try {
            // İstifadəçini tap
            $user = User::findOrFail($id);

            DB::beginTransaction();

            // Validated məlumatları al
            $validated = $request->validated();

            // User məlumatlarını ayır (bank məlumatları olmadan)
            $userData = [
                'name' => $validated['name'] ?? $user->name,
                'email' => $validated['email'] ?? $user->email,
                'phone' => $validated['phone'] ?? $user->phone,
                'voen' => $validated['voen'] ?? $user->voen,
                'role_id' => $validated['role_id'] ?? $user->role_id,
                'address' => $validated['address'] ?? $user->address,
                'building' => $validated['building'] ?? $user->building,
                'floor' => $validated['floor'] ?? $user->floor,
                'apartment' => $validated['apartment'] ?? $user->apartment,
            ];

            // Şifrə əlavə et (əgər göndərilibsə)
            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            // İstifadəçini yenilə
            $user->update($userData);

            // Bank məlumatlarını ayır
            $bankData = array_filter([
                'currency' => $validated['currency'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_email' => $validated['bank_email'] ?? null,
                'bank_phone' => $validated['bank_phone'] ?? null,
                'bank_address' => $validated['bank_address'] ?? null,
                'branch_code' => $validated['branch_code'] ?? null,
                'bank_voen' => $validated['bank_voen'] ?? null,
                'swift_code' => $validated['swift_code'] ?? null,
                'correspondent_account' => $validated['correspondent_account'] ?? null,
                'beneficiary_name' => $validated['beneficiary_name'] ?? null,
                'beneficiary_account' => $validated['beneficiary_account'] ?? null,
                'beneficiary_voen' => $validated['beneficiary_voen'] ?? null,
            ], fn($value) => !is_null($value));

            // Bank məlumatlarını yenilə və ya yarat
            if (!empty($bankData)) {
                $user->bankAccount()->updateOrCreate(
                    ['user_id' => $user->id],
                    $bankData
                );
            }

            DB::commit();

            // Yenilənmiş məlumatları relation ilə yüklə
            $user->load('bankAccount', 'role');

            return response()->json([
                'status' => 'success',
                'message' => 'Məlumatlar uğurla yeniləndi',
                'data' => $user
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'İstifadəçi tapılmadı',
                'error' => 'ID: ' . $id . ' olan istifadəçi mövcud deyil'
            ], 404);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Corporate update error', [
                'user_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Yeniləmə zamanı xəta baş verdi',
                'error' => config('app.debug') ? $e->getMessage() : 'Sistem xətası'
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);

            $user->update([
                'is_deleted' => 1
            ]);


            return response()->json([
                'status' => 'success',
                'message' => 'Istifadəçi uğurla silindi'
            ]);

        } catch (\Exception $e) {
            Log::error('Corporate delete failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Silinmə zamanı xəta baş verdi',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
