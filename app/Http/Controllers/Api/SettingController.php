<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        try {
            $settings = Setting::all()->pluck('value', 'key');

            return response()->json([
                'status' => true,
                'message' => 'Bütün tənzimləmələr uğurla gətirildi.',
                'data' => $settings
            ]);
        } catch (\Exception $e) {
            Log::error('Settings index xətası: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Tənzimləmələri gətirərkən xəta baş verdi.'
            ], 500);
        }
    }

    public function update(Request $request)
    {
        try {
            foreach ($request->all() as $key => $value) {
                if ($request->hasFile($key)) {
                    $file = $request->file($key);
                    $path = $file->store('settings', 'public');
                    $value = Storage::url($path);
                }

                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );

                Log::info("Setting yeniləndi: $key => $value");
            }

            return response()->json([
                'status' => true,
                'message' => 'Tənzimləmələr uğurla yeniləndi.'
            ]);
        } catch (\Exception $e) {
            Log::error('Settings update xətası: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Tənzimləmələri yeniləmək mümkün olmadı.'
            ], 500);
        }
    }

    public function destroy($key)
    {
        try {
            $setting = Setting::where('key', $key)->firstOrFail();
            $setting->delete();

            Log::info("Setting silindi: $key");

            return response()->json([
                'status' => 'success',
                'message' => "Setting uğurla silindi.",
                'data' => ['key' => $key]
            ]);
        } catch (\Exception $e) {
            Log::error('Settings delete xətası: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => "Setting silinərkən xəta baş verdi.",
                'data' => null
            ], 500);
        }
    }
}
