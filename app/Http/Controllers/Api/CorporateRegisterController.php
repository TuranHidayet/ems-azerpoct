<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorporateRegisterRequest;
use App\Models\User;
use App\Models\UserBankAccount;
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

    public function update(CorporateRegisterRequest $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            Log::info('Corporate user update attempt', ['user_id' => $user->id]);

            $user->update([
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
                'password' => $request->password
                    ? Hash::make($request->password)
                    : $user->password,
            ]);

            $bank = UserBankAccount::where('user_id', $user->id)->first();

            $uploadedFiles = $bank && $bank->files ? $bank->files : [];

            if ($request->hasFile('files')) {
                $files = $request->file('files');

                if (!is_array($files)) {
                    $files = [$files];
                }

                foreach ($files as $index => $file) {
                    if ($file->isValid()) {
                        $path = $file->store('user_bank_accounts', 'public');
                        $uploadedFiles[] = $path;

                        Log::info("Updated file {$index} uploaded", ['path' => $path]);
                    }
                }
            }

            if ($bank) {
                $bank->update([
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
                    'files' => $uploadedFiles
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Corporate istifadəçi uğurla yeniləndi',
                'data' => [
                    'user' => $user,
                    'bank' => $bank,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Corporate update failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Yeniləmə zamanı xəta baş verdi',
                'error' => $e->getMessage()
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
