<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProfileRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    public function index()
    {
        $profiles = Profile::with('user')->get();
        Log::info('Bütün profillər listləndi.');

        return response()->json([
            'status' => 'success',
            'message' => 'Bütün profillər uğurla yükləndi.',
            'data' => $profiles
        ]);
    }

    public function store(StoreProfileRequest $request)
    {
        $profile = Profile::create($request->validated());
        Log::info("Yeni profil yaradıldı: user_id={$profile->user_id}");

        return response()->json([
            'status' => 'success',
            'message' => 'Profil uğurla yaradıldı.',
            'data' => $profile
        ]);
    }

    public function show(Profile $profile)
    {
        Log::info("Profil göstərildi: id={$profile->id}");
        return response()->json([
            'status' => 'success',
            'message' => 'Profil məlumatları yükləndi.',
            'data' => $profile
        ]);
    }

    public function update(UpdateProfileRequest $request, Profile $profile)
    {
        $profile->update($request->validated());
        Log::info("Profil yeniləndi: id={$profile->id}");

        return response()->json([
            'status' => 'success',
            'message' => 'Profil uğurla yeniləndi.',
            'data' => $profile
        ]);
    }

    public function destroy(Profile $profile)
    {
        $profile->delete();
        Log::info("Profil silindi: id={$profile->id}");

        return response()->json([
            'status' => 'success',
            'message' => 'Profil uğurla silindi.',
            'data' => null
        ]);
    }

    public function myProfile()
    {
        $user = auth()->user(); 
        $profile = $user->profile; 

        if (!$profile) {
            return response()->json([
                'status' => 'error',
                'message' => 'Profil tapılmadı',
                'data' => null
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Profil yükləndi',
            'data' => $profile
        ]);
    }
}
